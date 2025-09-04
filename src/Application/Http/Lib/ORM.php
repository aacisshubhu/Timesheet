<?php

namespace Wowdash\Http\Lib;

use Wowdash\Filter\AbstractFilter;
use Wowdash\Lib\AuditService;
use Wowdash\Scope\IsDeletedScope;
use Closure;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Doctrine\DBAL\DriverManager;
use Awobaz\Compoships\Compoships;
use Illuminate\Support\Facades\DB;
use Awobaz\Compoships\Database\Eloquent\Relations\BelongsTo as RelationsBelongsTo;
use Awobaz\Compoships\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany as RelationsHasMany;

/**
 * @method ORM offset(mixed $page_start)
 * @method ORM limit(mixed $page_end)
 * @method ORM whereNotNull(string $string)
 * @method ORM where(mixed $cond, string $operator = null, mixed $value = null)
 * @method int count(Expression|string $column = '*')
 * @method Collection pluck(string $value, string $key = null)
 * @method ORM distinct()
 * @method string|int value(string $column)
 * @method ORM selectSub(callable $callback, string $columnAs)
 * @method ORM leftJoin(string $table, $left, $operator = null, $right = null, $boolean = 'and')
 * @method ORM with(mixed $relations)
 * @method ORM whereHas(string $relation, callable $condition)
 * @method ORM has(string $relation)
 */
class ORM
{
    use Compoships;
    /**
     * @var Builder
     */
    protected $builder;

    protected $model;

    protected $dump = false;

    static $operators = [
        '=', '<', '>', '<=', '>=', '<>', '!=', '<=>',
        'like', 'like binary', 'not like', 'ilike',
        '&', '|', '^', '<<', '>>', '&~',
        'rlike', 'not rlike', 'regexp', 'not regexp',
        '~', '~*', '!~', '!~*', 'similar to',
        'not similar to', 'not ilike', '~~*', '!~~*',
    ];
    private $recursive = false;
    private $contain = [];
    private $recursiveHeaders = [];
    private $nullable = [];
    private $withJoins = false;
    private $useCoNo = false;
    private $event = 'update';

    function __construct(Builder $builder)
    {
        $this->builder = $builder;
    }

    /**
     * Create a new ORM instance from an Eloquent model.
     *
     * @param \Illuminate\Database\Eloquent\Model $eloquent The Eloquent model instance.
     * @param string|null $aka An alias for the model (optional).
     * @param bool $useCoNo Whether to use the "CoNo" parameter (optional, default is false).
     *
     * @return ORM|static.
     */
    public static function model(Model $eloquent, $aka = null, $useCoNo = false)
    {
        $query = $eloquent->newQuery()->withoutGlobalScopes([
            SoftDeletingScope::class,
            IsDeletedScope::class,
        ]);
        
        $aka = $aka ?: class_basename($eloquent);
        if ($eloquent->exists) {
            $query->where("$aka.id", $eloquent->id);
        }
        return static::from($query, $aka, $useCoNo)->setModel($eloquent);
    }

    public function setModel($eloquent)
    {
        $this->model = $eloquent;
        return $this;
    }

    private static function leftJoinRelationNested($relation, $builder, $model, $modelAlias): ORM
    {
        $relations = is_array($relation) ? $relation : [$relation => $relation];
        return (new static($builder))->join('left', $relations, $model, $modelAlias);
    }

    public function __call($method, $parameters)
    {
        if (method_exists($this, $method)) {
            return call_user_func_array([$this, $method], $parameters);
        } else {
            $result =  call_user_func_array([$this->builder, $method], $parameters);
            if ($result instanceof Builder) {
                return $this;
            }
            return $result;
        }
    }

    public static function addConditions(Builder $query, array $conditions, \Closure $cb = null)
    {
        if (is_callable($cb)) {
            $cb($query, $conditions);
        }
        self::_build_conditions($query, $conditions);
        return $query;
    }

    public function useCoNo($bool)
    {
        $this->useCoNo = $bool;
    }

    public static function from(Builder $query, $aka = null, $useCoNo = false): ORM
    {
        $self = new static($aka ? $query->from($query->from . ' as ' . $aka) : $query);
        $self->useCoNo($useCoNo);
        if ($useCoNo && Schema::hasColumn($tbl = $query->getModel()->getTable(), 'co_no')) {
            $self->conditions([$aka ? "$aka.co_no" : "$tbl.co_no" => session('userdata.co_no', 1)]);
        }
        return $self;
    }

    private function mapper($collection)
    {
        return $collection->map(function ($item) {
            foreach ($item->getRelations() as $rel => $values) {
                $item->$rel = $values ? $values->toArray() : null;
            }
            return $item;
        });
    }

    /**
     * @return \Illuminate\Support\Collection|array|static
     */
    public function select($headers, string $main = 'flatten')
    {
        $this->handleRecursive($headers, $main);
        return Collection::make($this->builder->addSelect($headers)->get()
            ->when($this->dump, function () {
                dump($this->builder->toSql(), $this->builder->getBindings());
                $q = to_sql($this->builder, true);
                dd($q, $this->dump);
            })
            ->when($this->recursive && !empty($this->contain), function ($collection) {
                return $this->mapper($collection);
            })->map($this->map_headers($headers, $main)));
    }

    public function first($headers, string $main = 'flatten')
    {
        $this->handleRecursive($headers, $main);
        return (clone $this->builder)->limit(1)->addSelect($headers)->get()
            ->when($this->dump, function () use ($headers) {
                dump((clone $this->builder)->limit(1)->addSelect($headers)->toSql(), $this->builder->getBindings());
                $q = to_sql((clone $this->builder)->limit(1)->addSelect($headers), false);
                dd($q, $this->dump);
            })->when($this->recursive && !empty($this->contain), function ($collection) {
                return $this->mapper($collection);
            })->map($this->map_headers($headers, $main))->first();
    }

    public static function leftJoinRelation($relation, $builder): ORM
    {
        $relations = is_array($relation) ? $relation : [$relation => $relation];
        return (new static($builder))->join('left', $relations);
    }

    public function join(string $joinType, array $relations, $model = null, $modelAlias = null)
    {
        $join = "{$joinType}Join";
        foreach ($relations as $relation_name => $prefix) {
            $query = ($model ? $model->query() : $this->builder);
            $relation = $query->getRelation($relation_name);

            $isApplicable = $relation instanceof HasOne || $relation instanceof BelongsTo;
            $isApplicable = $isApplicable || $relation instanceof \Awobaz\Compoships\Database\Eloquent\Relations\HasOne;

            $isApplicable = $isApplicable || $relation instanceof RelationsHasMany || $relation instanceof HasMany;

            if (!$isApplicable) {
                continue;
            }

            if($relation instanceof BelongsTo || $relation instanceof RelationsBelongsTo) {
                $fk = $relation->getOwnerKeyName();
                $lk = $relation->getForeignKeyName();
            } else {
                $fk = $relation->getForeignKeyName();
                $lk = $relation->getLocalKeyName();
            }

            $tbl = $relation->getModel()->getTable();
            $localTbl = $query->getModel()->getTable();
            $from = explode(' as ', $query->from);

            if (count($from) === 1 && $modelAlias) {
                $from = [$from[0], $modelAlias];
            }
            $local = array_pop($from);
            if (is_array($fk) && is_array($lk)) {
                $this->builder->$join("$tbl as $prefix", function ($join) use ($tbl, $localTbl, $fk, $lk, $local, $prefix, $relation) {
                    $once = true;
                    foreach ($fk as $i => $fk_name) {
                        $join->on("$prefix.$fk_name", '=', strpos($lk[$i], '.') === false ? "$local.$lk[$i]" : $lk[$i]);
                        if ($this->useCoNo && $once && Schema::hasColumn($tbl, 'co_no') && Schema::hasColumn($localTbl, 'co_no')) {
                            $once = false;
                            $join->on("$prefix.co_no", '=', strpos($lk[$i], '.') === false ? "$local.co_no" : substr($lk[$i], 0, strpos($lk[$i], '.')) . '.co_no');
                        }
                    }
                    if (!empty($relation->getBaseQuery()->wheres)) {
                        $this->nestedWhereOnRelation($relation, $join, $prefix);
                    }
                });
            } elseif (is_string($fk) && is_string($lk)) {
                if (!empty($relation->getBaseQuery()->wheres)) {
                    $this->builder->$join("$tbl as $prefix", function ($join) use ($tbl, $localTbl, $fk, $lk, $local, $prefix, $relation) {
                        $join->on("$prefix.$fk", '=', strpos($lk, '.') === false ? "$local.$lk" : $lk);
                        if ($this->useCoNo && Schema::hasColumn($tbl, 'co_no') && Schema::hasColumn($localTbl, 'co_no')) {
                            $join->on("$prefix.co_no", '=', strpos($lk, '.') === false ? "$local.co_no" : substr($lk, 0, strpos($lk, '.')) . '.co_no');
                        }
                        $this->nestedWhereOnRelation($relation, $join, $prefix);
                    });
                } else {
                    $this->builder->$join("$tbl as $prefix", function ($join) use ($tbl, $localTbl, $fk, $lk, $local, $prefix, $relation) {
                        $join->on("$prefix.$fk", '=', strpos($lk, '.') === false ? "$local.$lk" : $lk);
                        if ($this->useCoNo && Schema::hasColumn($tbl, 'co_no') && Schema::hasColumn($localTbl, 'co_no')) {
                            $join->on("$prefix.co_no", '=', strpos($lk, '.') === false ? "$local.co_no" : substr($lk, 0, strpos($lk, '.')) . '.co_no');
                        }
                    });
                }
            } else {
                throw new \Exception('Invalid foreign key or local key');
            }
        }
        return $this;
    }

    public function toSql($columns = [], $main = null)
    {
        $this->handleRecursive($columns, $main);
        dd(to_sql($this->builder->select($columns), false), $this->builder->toSql(), $this->builder->getBindings());
        return $this;
    }

    /**
     *
     * @return static|ORM
     */
    public function id($id): ORM
    {
        return $this->conditions(['id' => $id]);
    }

    /**
     *
     * @return static|ORM
     */
    public function conditions(array $grp_cond): ORM
    {
        static::addConditions($this->builder, $grp_cond);
        return $this;
    }

    public function when($condition, $where, $else = null): ORM
    {
        if ($condition) {
            if (is_array($where)) {
                static::addConditions($this->builder, $where);
            } else if (is_callable($where)) {
                $where($this);
            }
        } else {
            if (is_array($else)) {
                static::addConditions($this->builder, $else);
            } else if (is_callable($else)) {
                $else($this);
            }
        }
        return $this;
    }

    public function apply_contains($relations, $nullable = false)
    {
        foreach ($relations as $relation_name => $as) {
            if (empty($as)) continue;
            if (is_array($as)) {
                $this->apply_contains($as, $nullable[$relation_name]);
                continue;
            }
            $relation_name = is_numeric($relation_name) ? $as : $relation_name;
            if (strpos($relation_name, '.') !== false) {
                $this->nestedContains($relation_name, $as, $nullable);
                continue;
            }
            $this->builder = static::leftJoinRelation([$relation_name => $as], $this->builder)->builder;
            if (!$nullable) {
                $this->builder->whereNotNull("$as.id");
            }
        }
        return $this;
    }

    /**
     * @param Builder $query
     */
    private static function _build_conditions($query, $conditions, $and_or = 'AND')
    {
        if (empty($conditions))
            return;

        foreach ($conditions as $key => $val) {

            $operator = explode(' ', $key);
            $operator = count($operator) > 1 ? trim($operator[1]) : '';
            $column = trim(explode(' ', $key)[0]);

            if (strtoupper($key) == 'AND' || strtoupper($key) == 'OR') {
                $action = $and_or == 'AND' ? 'where' : 'orWhere';
                $query->$action(function ($query) use ($val, $key, $and_or) {
                    static::_build_conditions($query, $val, strtoupper($key));
                    //                    $where = strtoupper($key) == 'AND' ? 'where' : 'orWhere';
                    //                    $query->$where(function ($query) use ($val, $key) {
                    //                        static::_build_conditions($query, $val, strtoupper($key));
                    //                    });
                });
            } elseif (is_numeric($key) && is_array($val)) {
                static::_build_conditions($query, $val, $and_or);
            } elseif ((strtoupper($key) == 'EXISTS' || strtoupper($key) == 'NOT EXISTS') && is_array($val)) {
                throw_if(empty($val) || !isset($val['model']) || !isset($val['link']));
                if ($and_or == 'AND') {
                    $query->whereExists(function ($subQuery) use ($val) {
                        $model = 'App\\Models\\' . $val['model'];
                        return $subQuery->select([$val['field'] ?? '*'])->from((new $model)->getTable() . " as {$val['model']}")
                            ->whereRaw(implode(' AND ', $val['link']));
                    });
                } else {
                    $query->orWhereExists(function ($subQuery) use ($val) {
                        $model = 'App\\Models\\' . $val['model'];
                        return $subQuery->select([$val['field'] ?? '*'])->from((new $model)->getTable() . " as {$val['model']}")
                            ->whereRaw(implode(' AND ', $val['link']));
                    });
                }
            } elseif (strtoupper(substr($key, -5)) == 'PLAIN') {
                if (empty($val))
                    continue;
                if ($and_or == 'AND') {
                    $query->where($column, '=', $val);
                } else {
                    $query->orWhere($column, '=', $val);
                }
            } elseif (substr(trim($key), -4) != 'LIKE' && is_array($val)) {
                if (empty($val))
                    continue;
                if (substr(trim($key), -3) == 'NOT') {
                    if ($and_or == 'AND') {
                        $query->whereNotIn($column, $val);
                    } else {
                        $query->orWhereNotIn($column, $val);
                    }
                } else {
                    if ($and_or == 'AND') {
                        $query->whereIn($column, $val);
                    } else {
                        $query->orWhereIn($column, $val);
                    }
                }
            } else {
                $key = trim($key);
                if (preg_match("/ ([\=<>!]+|LIKE|NOT)$/i", $key)) {
                    if (strtoupper(substr($key, -3)) == 'NOT' && is_null($val)) {
                        if ($and_or == 'AND') {
                            $query->whereNotNull($column);
                        } else {
                            $query->orWhereNotNull($column);
                        }
                    } elseif (strtoupper(substr($key, -3)) == 'NOT' && !is_null($val)) {
                        if (is_array($val)) {
                            if ($and_or == 'AND') {
                                $query->whereNotNull($column);
                            } else {
                                $query->orWhereNotNull($column);
                            }
                        } else {
                            if ($and_or == 'AND') {
                                $query->where($column, '!=', $val);
                            } else {
                                $query->orWhere($column, '!=', $val);
                            }
                        }
                    } elseif ((substr($key, -2) == '!=' || substr($key, -2) == '<>') && is_null($val)) {
                        $query->whereNotNull($column);
                    } elseif (substr($key, -4) == 'LIKE') {
                        if (is_array($val)) {
                            if (substr($key, -8, -5) == 'NOT') {
                                if ($and_or == 'AND') {
                                    $query->whereNotIn($column, $val);
                                } else {
                                    $query->orWhereNotIn($column, $val);
                                }
                            } else {
                                if ($and_or == 'AND') {
                                    $query->whereIn($column, $val);
                                } else {
                                    $query->orWhereIn($column, $val);
                                }
                            }
                        } else {
                            if (substr($key, -8, -5) == 'NOT') {
                                if ($and_or == 'AND') {
                                    $query->where($column, 'not like', $val);
                                } else {
                                    $query->orWhere($column, 'not like', $val);
                                }
                            } else {
                                if ($and_or == 'AND') {
                                    $query->where($column, 'like', $val);
                                } else {
                                    $query->orWhere($column, 'like', $val);
                                }
                            }
                        }
                    } elseif (in_array(strtolower($operator), self::$operators)) {
                        if ($and_or == 'AND') {
                            $query->where($column, $operator, $val);
                        } else {
                            $query->orWhere($column, $operator, $val);
                        }
                    } else {
                        throw new \Exception('Invalid operator');
                    }
                } else {
                    if (is_null($val)) {
                        if ($and_or == 'AND') {
                            $query->whereNull($key);
                        } else {
                            $query->orWhereNull($key);
                        }
                    } else {
                        if ($and_or == 'AND') {
                            $query->where($key, '=', $val);
                        } else {
                            $query->orWhere($key, '=', $val);
                        }
                    }
                }
            }
        }
    }

    public function orderBy($field, string $direction = 'asc'): ORM
    {
        if (is_array($field)) {
            foreach ($field as $f => $d) {
                $field = is_numeric($f) ? $d : $f;
                $direction = is_numeric($f) ? 'asc' : $d;
                $this->orderBy($field, $direction);
            }
        } else {
            $this->builder->orderBy($field, $direction);
        }
        return $this;
    }

    /**
     *
     * @return static|object
     */
    public function create(array $data): object
    {
        $creator = $data['userc_id'] ??= auth()->id();
        // $data['userc_date'] ??= date('Y-m-d');
        // $data['userc_time'] ??= CommonFunction::getSecConv(time());
        // $data['useru_id'] ??= session('userdata.usrlog');
        // $data['useru_date'] ??= date('Y-m-d');
        // $data['useru_time'] ??= CommonFunction::getSecConv(time());
        // $this->columnAndCoNo($data);
        if(!empty($this->morphFields) && !is_null($this->model)) {
            $data = array_merge($data, $this->morphFields);
        }

        $rec = $this->builder->create($data);

        // AuditService::actionCreate($rec, $creator);

        return $rec;
    }

    private function columnAndCoNo(array &$data)
    {
        // $cols = getColumns($this->builder->getModel()->getTable());
        // foreach ($data as $key => $val) {
        //     if ($key == 'id') {
        //         unset($data[$key]);
        //         continue;
        //     }
        //     if (!isset($cols[$key])) {
        //         unset($data[$key]);
        //         continue;
        //     }
        //     if ($cols[$key]['type'] === 'boolean') {
        //         $data[$key] = getBooleanFrom($val);
        //     }
        // }
        // if (in_array('co_no', array_keys($cols)) && $this->useCoNo) {
        //     $data['co_no'] ??= session('userdata.co_no', 1);
        // }
    }

    protected $called = [];

    private function nestedContains($relation_name, $as, $nullable = false)
    {
        $as = explode('.', $as);
        $parentChildRelation = explode('.', $relation_name);
        $base = $this->builder->getModel();
        $from = explode(' as ', $this->builder->from);
        $local = array_pop($from);
        foreach ($parentChildRelation as $i => $pcRel) {
            $rel = $base->{$pcRel}();
            $isApplicable = $rel instanceof HasOne || $rel instanceof \Awobaz\Compoships\Database\Eloquent\Relations\HasOne;
            $isApplicable = $isApplicable || $rel instanceof BelongsTo || $rel instanceof RelationsBelongsTo;
            $isApplicable = $isApplicable || $rel instanceof HasMany || $rel instanceof \Illuminate\Database\Eloquent\Relations\HasMany;
            if (!$isApplicable) {
                abort(505, "Relationship [$pcRel] not supported on contains");
            }
            $mCalled = $this->called[get_class($base)] ?? [];
            if (!in_array($pcRel, $mCalled)) {
                $this->called[get_class($base)] = array_merge($this->called[get_class($base)] ?? [], [$pcRel]);
                static::leftJoinRelationNested([$pcRel => $as[$i]], $this->builder, $base, $local);
                if (!$nullable) {
                    $this->builder->whereNotNull("{$as[$i]}.id");
                }
            }
            $base = $rel->getRelated();
            $local = $pcRel;
        }
    }

    /**
     * @throws \Exception
     */
    protected function nestedWhereOnRelation($relation, $join, $prefix): void
    {
        foreach ($relation->getBaseQuery()->wheres as $where) {
            if ($where['type'] === 'Nested') {
                $func = 'where';
                if ($where['boolean'] === 'or') {
                    $func = 'orWhere';
                }
                $join->$func(function ($join) use ($where, $prefix) {
                    foreach ($where['query']->wheres as $where2) {
                        $column = (str_contains($where2['column'], '.') ? '' : "$prefix.") . $where2['column'];
                        $where2['value'] = $where2['type'] === 'Null' ? null : $where2['value'];
                        if ($where2['boolean'] === 'and') {
                            $join->where($column, $where2['operator'] ?? '=', $where2['value']);
                        } elseif ($where2['boolean'] === 'or') {
                            $join->orWhere($column, $where2['operator'] ?? '=', $where2['value']);
                        } else {
                            throw new \Exception("Unknown boolean {$where2['boolean']} complex query on relation");
                        }
                    }
                });
                continue;
            }
            $column = (str_contains($where['column'], '.') ? '' : "$prefix.") . $where['column'];
            if ($where['boolean'] === 'and') {
                $join->where($column, $where['operator'], $where['value']);
            } elseif ($where['boolean'] === 'or') {
                $join->orWhere($column, $where['operator'], $where['value']);
            } else {
                throw new \Exception("Unknown boolean {$where['boolean']} complex query on relation");
            }
        }
    }

    public function delete()
    {
        /**@var \Illuminate\Database\Eloquent\Model[] $recs */
        $recs = $this->builder->get();
        foreach ($recs as $rec) {
            AuditService::actionDelete($rec, auth()->id());
            $rec->delete();
        }

        return true;
    }

    public function softDelete()
    {
        $this->event = 'soft-delete';
        return $this->update([
            'is_deleted' => 1,
            'deleted_at' => now(),
            'userd_id' => auth()->id(),
        ]);
    }
    

    /**
     * @return object|static|null
     */
    public function find(string $field, $uniqueId)
    {
        return $this->builder->where($field, '=', $uniqueId)->first();
    }

    /**
     * @return array|static|null
     */
    public function findFirst(string $field, $uniqueId)
    {
        return static::from($this->builder, null, false)->conditions([$field => $uniqueId])->first(['*']);
    }

    /**
     *
     * @return static|object|null
     */
    public function update(array $data): ?Model
    {
        $updator = $data['useru_id'] ??= auth()->id();
        // $data['useru_date'] ??= date('Y-m-d');
        // $data['useru_time'] ??= CommonFunction::getSecConv(time());
        $this->columnAndCoNo($data);

        $models = $this->builder->get();

        if ($models->isEmpty()) {
            return null;
        }

        // $this->builder->update($data);

        foreach($models as $model) {
            foreach ($data as $key => $value) {
                $model->{$key} = $value;
            }
            AuditService::actionUpdate($model, $updator, $this->event);
            $model->save();
        }

        return $models->first();
    }

    public function updateOrCreate(array $attributes, array $data = [], array $onlyCreatable = [])
    {
        $res = $this->conditions($attributes)->update($data);
        if ($res === null) {
            $res = $this->create(array_merge($attributes, $data, $onlyCreatable));
        }
        return $res;
    }

    public function groupBy(...$groups): ORM
    {
        $this->builder->groupBy(...$groups);
        return $this;
    }

    public function recursive(int $int = 1, $withJoins = false): ORM
    {
        $this->recursive = $int;
        $this->withJoins = $withJoins;
        return $this;
    }

    public function contains($array, $nullable = false): ORM
    {
        $this->contain[] = $array;
        $this->nullable[] = $nullable;
        return $this;
    }

    private function handleRecursive(&$headers, $main)
    {
        $this->builder->when($this->recursive && !empty($this->contain), function ($query) use ($main, &$headers) {
            $query->with(array_reduce(Arr::flatten($this->contain), function ($acc, $relation) use ($headers) {
                $prev = '';
                foreach (explode('.', $relation) as $rel) {
                    $select = array_reduce($headers, function ($carry, $item) use ($rel) {
                        if (str_starts_with($item, "$rel.")) {
                            $carry[] = substr($item, strlen($rel) + 1);
                        }
                        return $carry;
                    }, []);
                    if (!in_array('id', $select)) {
                        $select[] = 'id';
                    }
                    $acc[] = $prev . $rel . ':' . implode(',', $select);
                    $prev = $prev . $rel . '.';
                }
                return $acc;
            }, []));
            throw_unless($main, new \Exception("Recursive query must be on main table"));
            $this->recursiveHeaders = array_filter($headers, function ($header) use ($main) {
                return !str_starts_with($header, $main . '.');
            });
            $headers = array_filter($headers, function ($header) use ($main) {
                return str_starts_with($header, $main . '.');
            });
            if ($this->withJoins) {
                $this->apply_contains($this->contain, $this->nullable);
            }
        }, function () {
            $this->apply_contains($this->contain, $this->nullable);
        });

        if ($main === 'raw') {
            $headers = array_map(function ($col) {
                if ($col instanceof Expression) return $col;
                return DB::raw("$col as '$col'");
            }, $headers);
        }

        return $this;
    }

    public function getColumn($table)
    {
        return Schema::getColumnListing($table);
    }
    // public function getColumn($table)
    // {
    //     return DB::getDoctrineSchemaManager()->listTableColumns($table);
    // }

    function _map_headers(array $headers, string $main = null): Closure
    {
        return function (Model $item) use ($headers, $main) {
            if ($main === 'flatten') {
                $values = $item->toArray();
                $data = [];
                foreach ($values as $key => $value) {
                    $data[trim($key, '"\'')] = $value;
                }
                return $data;
            } elseif ($main === 'raw') {
                $values = $item->toArray();
                $data = [];
                foreach ($values as $key => $value) {
                    if (strpos($key, '.') === false) {
                        $data[$key] = $value;
                    } else {
                        list($key, $col) = explode('.', $key);
                        $data[$key][$col] = $value;
                    }
                }
                return $data;
            }
            $result = [];
            foreach (array_merge($headers, $this->recursiveHeaders) as $header) {
                if ($header instanceof Expression) {
                    $tempHeader = explode(' as ', $header . '');
                    $last = trim(array_pop($tempHeader), '"\'');
                    @list($tempKey, $tempColumn) = explode('.', $last);
                    if ($tempColumn == null) {
                        $item[$tempKey] = $item[$last];
                        $header = $main ? "$main.$tempKey" : $tempKey;
                    } else {
                        $item[$tempColumn] = $item[$last];
                        $header = "$tempKey.$tempColumn";
                    }
                }
                @list($key, $column) = explode('.', $header);
                if ($column && str_contains(strtolower($column), ' as ')) {
                    $temp = explode(' as ', $column);
                    if (count($temp) == 1) {
                        $temp = explode(' AS ', $column);
                    }
                    $column = trim(array_pop($temp), '"\'');
                } elseif (str_contains(strtolower($key), ' as ')) {
                    $temp = explode(' as ', $key);
                    if (count($temp) == 1) {
                        $temp = explode(' AS ', $key);
                    }
                    $key = trim(array_pop($temp), '"\'');
                }
                if ($main && $key === $main) {
                    if (isset($result[$key])) continue;
                    $result[$key] = $item->toArray();
                    continue;
                }
                if (in_array($header, $this->recursiveHeaders)) {
                    if (isset($result[$key])) continue;
                    $result[$key] = Arr::get($result[$main], $key, []);
                    if (Arr::isAssoc($result[$key] ?? [])) {
                        continue;
                    } else {
                        $result[$key] = array_map(map_headers_assoc($this->recursiveHeaders, $key), $result[$key] ?? []);
                    }
                    continue;
                }
                if ($key === '*') {
                    $result = $item->toArray();
                    continue;
                } elseif ($column === '*') {
                    $result[$key] = $item->toArray();
                    continue;
                }
                if ($column === null) {
                    $result[$key] = $item[$key];
                } else {
                    $result[$key][$column] = $item[$column];
                }
            }
            return $result;
        };
    }



    function map_headers(array $headers, string $main = null): Closure
    {
        $colsSchema = [];
        return function ($item) use ($headers, $main, &$colsSchema) {
            $cols = isset($colsSchema[$item->getTable()]) ? $colsSchema[$item->getTable()] : $this->getColumn($item->getTable());
            $colsSchema[$item->getTable()] = $cols;
            foreach ($cols as $key) {
                // $key = $column->getName();
                if ($key === 'terms') continue;
                // if ($column->getType()->getName() == 'boolean' && isset($item[$key])) {
                //     $item[$key] = $item[$key] ? 'Yes' : 'No';
                //     continue;
                //     // TODO: add support for custom true/false values
                // }
                if ($item[$key] && is_string($item[$key]) && $main !== 'raw') {
                    // replace chr(13) with ''
                    $item[$key] = preg_replace('/\r/', '', $item[$key], -1);
                }
            }
            return $this->_map_headers($headers, $main)($item);
        };
    }

    public function addSelect(array $columns, $main = null): ORM
    {
        $this->handleRecursive($columns, $main);
        $this->builder->select($columns);
        return $this;
    }

    public function leftJoinSub(ORM $joinQuery, Closure $joinOn, string $alias): ORM
    {
        $this->builder->leftJoinSub($joinQuery->builder, $alias, $joinOn);
        return $this;
    }

    public function getBuilder()
    {
        return $this->builder->clone();
    }

    /**
     * @return Builder|static
     */
    public function getQuery()
    {
        $orm = (new static($this->getBuilder()));
        foreach($this->contain as $i => $c) {
            $orm->contains($c, $this->nullable[$i]);
        }
        return $orm
            ->handleRecursive($header, 'flatten')
            ->getBuilder();
    }

    public function arr(array $columns, $main = 'flatten'): array
    {
        return $this->select($columns, $main)->toArray();
    }

    public function useFilter(AbstractFilter $filter, $default = [])
    {
        $filter->dataTable($this->builder);
        $filter->default($default);
        return $this;
    }

    public function dump(...$vars)
    {
        $this->dump = $vars ?: true;
        return $this;
    }

    public function withoutDelete($aka = null)
    {
        $from = explode('as', $aka ?: $this->builder->from);
        $aka = trim(array_pop($from));
        return $this->conditions(["$aka.is_deleted" => 0]);
    }

    private  $morphFields = [];
    public function morph(string $relation)
    {
        $relation = $this->builder->getRelation($relation);
        $relatedModel = $relation->getRelated();
        return ORM::model($relatedModel)->setMorphFields([
            $relation->getForeignKeyName() => $this->model->id,
            $relation->getMorphType() => $this->model->getMorphClass(),
        ]);
    }

    private function setMorphFields(array $array)
    {
        $this->morphFields = $array;
        return $this;
    }

    public static function concat($alias, ...$columns)
    {
        $alias = is_null($alias) ? '' : " as $alias";
        return DB::raw(sprintf("CONCAT(%s){$alias}", implode(',', $columns)));
    }
}
