<?php

// namespace Helpers;

// use App\Models\LayoutBuilder;
// use App\Models\Role;
// use App\Models\Settings\Lookups;
// use App\Models\User;

use Wowdash\Models\Hr;
use Wowdash\Models\LayoutBuilder;
use Wowdash\Models\Lookup;
use Wowdash\Models\Lookups;
use Wowdash\Models\Role;
use Wowdash\Models\SiteSettings;
use Wowdash\Models\User;
use Wowdash\Models\UserRptMgr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * DEVELOPERS
 * ----------------------------------------------
 * SUMAN  THAPA - LEAD  (NEPALNME@GMAIL.COM)
 * ----------------------------------------------
 * - Aashish Karki
 * -----------------------------------------------
 * Created On: 6/12/2024
 *
 * THIS INTELLECTUAL PROPERTY IS COPYRIGHT Ⓒ 2019
 *  SHUBHU TECH PVT LTD , NEPAL. ALL RIGHT RESERVED
 */

//

/**
 * loop through data array and set property to target object
 * @param       $target
 * @param array $data
 * @param bool  $save
 * @return mixed $target
 */
function save_update($target, $data = array(), $save = true)
{
    foreach ($data as $key => $value) {
        $target->$key = $value;
    }

    $save = $save ? $target->save() : false;
    return $target;
}

/**
 * custom debugger function which simply print data and end execution
 * @param mixed ...$args
 */
function debugger(...$args)
{
    echo '<pre>';
    foreach ($args as $arg) {
        print_r($arg);
    }

    echo '</pre>';
    exit;
}

/**
 * format given date to default format configured in config/app.php
 * @param        $date
 * @param string|bool $format
 * @return false|string
 */
function newDate($date, $format = false)
{
    $config_format = config('app.date-format') ?: 'm/d/Y';
    $format = $format ?: $config_format;
    if ($date instanceof \Carbon\Carbon) {
        return $date->format($format);
    }

    $date = is_string($date) ? strtotime($date) : $date;
    return date($format, $date ?: strtotime('today'));
}
function formatDate($date)
{
    return date('Y-m-d', strtotime($date));
}
function holidayDate($date)
{
    $carbonDate = Carbon::parse($date);
    $today = Carbon::today();
    $tomorrow = Carbon::tomorrow();



    if ($carbonDate->isSameDay($today)) {
        return 'Today';
    } elseif ($carbonDate->isSameDay($tomorrow)) {
        return 'Tomorrow';
    } else {
        return $carbonDate->format('jS M') . ' (' . $carbonDate->format('l') . ')';
    }
}

function siteSettingsValue($code)
{
    if ($date = SiteSettings::where('code', $code)->where('is_deleted', 0)->first()) {
        return $date->value;
    }

    return false;
}


if (!function_exists('now')) {
    /**
     * Create a new Carbon instance for the current time.
     *
     * @param  \DateTimeZone|string|null $tz
     * @return \Illuminate\Support\Carbon
     */
    function now($tz = null)
    {
        return Carbon::now($tz);
    }
}
function next_week($date)
{
    return date_create($date)->add(DateInterval::createFromDateString('1 week'))->format('Y-m-d');
}

function prev_week($date)
{
    return date_create($date)->sub(DateInterval::createFromDateString('1 week'))->format('Y-m-d');
}



function fmt_date($date, $format = 'm/d/Y', $tz = null)
{
    $date = new DateTime($date, new DateTimeZone($sys_tz = config('app.timezone')));
    $date->setTimezone(new DateTimeZone($tz ?: $sys_tz));
    return $date->format($format);
}



/**
 * automatic dateRange generator
 * @param $year
 * @return string
 */
function dateRange($year)
{
    return newDate(strtotime("1 january $year")) . ' - ' . newDate(strtotime("31 dec $year"));
}



function bladeDate1($date)
{
    if (!is_null($date)) {
        //    return date('jS M, Y', strtotime($date));
        return date('h:m a - jS M, Y', strtotime($date));
    }
}

function formatDateFromNow($saved_time)
{
    $formated_saved_time = new DateTime($saved_time);
    $current_time = new DateTime();
    $interval = $current_time->diff($formated_saved_time);
    $time_difference = 0;

    if (!empty($interval->format('%a'))) {
        $time_difference = $interval->format('%a days ago');
    } elseif ($formated_saved_time->format('d') != $current_time->format('d')) {
        $time_difference = "yesterday";
    } elseif (!empty($interval->format('%h'))) {
        $time_difference = $interval->format('%h hr, %i min ago');
    } elseif (!empty($interval->format('%i'))) {
        $time_difference = $interval->format('%i min ago');
    } elseif (!empty($interval->format('%s'))) {
        $time_difference = $interval->format('%s sec ago');
    }
    return $time_difference;
}

function bladeDate($date)
{
    if (!is_null($date)) {
        return date('jS M, Y', strtotime($date));
    }
}
function bladeDateWithTime($date)
{
    if (!is_null($date)) {
        return date('jS M, Y h:m A', strtotime($date));
    }
}

/**
 * numeric format with default 2 decimal points
 * @param     $number
 * @param int $decimals
 * @return string
 */
function numeric_format($number, $decimals = 2)
{
    if (!is_numeric($number)) {
        return '';
    }

    return number_format($number, $decimals, '.', '');
}

/**
 * carbon helper for carbon instance
 * @param $dateString
 * @return \Carbon\Carbon
 */
function carbon($dateString)
{
    if ($dateString instanceof \Carbon\Carbon) {
        return $dateString;
    }

    if (gettype($dateString) === 'integer') {
        return \Carbon\Carbon::createFromTimestamp($dateString);
    }

    return \Carbon\Carbon::parse($dateString);
}

/**
 * finds the key in $collection and returns the value if not returns $default value
 * @param      $collection
 * @param      $key
 * @param null $default
 * @return null|$property->value|$property->value2
 */
function program($collection, $key, $default = null)
{
    $property = $collection->firstWhere('property', $key);
    return $property ? ($property->value ?: $property->value2) : $default;
}

/**
 * converts decimal to numeric total hours i.e hh:mm
 * @param $dec
 * @return string
 */
function total_hrs($dec)
{
    if (!is_numeric($dec)) {
        return $dec;
    }

    $hour = floor($dec);
    $min = round(60 * ($dec - $hour));
    $hour = preg_replace('/(\d)(?=(\d{3})+(?!\d))/', '$1,', $hour);
    return sprintf('%s:%s', $hour, $min < 10 ? "0$min" : $min);
}

/**
 * format cell in us standard
 * @param $cell
 * @return string
 */
function format_cell($cell): string
{
    return preg_replace('#(\d{3})(\d{3})(\d{4})#', '($1) $2-$3', $cell);
}

function consistsOfRole($role_name)
{

    $auth_id = auth()->id();

    return User::find($auth_id)->role_id === Role::where('name', $role_name)->first()->id;
}

function fetch_auth_name($id)
{

    $user = User::find($id);

    return $user->fullName();
}

if (!function_exists('format_to_us_date')) {
    function format_to_us_date($dateToFormat)
    {
        return date_create($dateToFormat)->format('m/d/Y');
    }
}

function filter_join($super, $props, $delimeter = ', ')
{
    $arrayFunc = function ($props, $super) {
        $result = [];
        foreach ($props as $index) {
            if (isset($super[$index]) && trim($super[$index])) {
                $result[] = trim($super[$index]);
            }
        }
        return $result;
    };

    $objectFunc = function ($props, $super) {
        $result = [];
        foreach ($props as $index) {
            if (isset($super->$index) && trim($super->$index)) {
                $result[] = trim($super->$index);
            }
        }
        return $result;
    };

    $result = getType($super) == 'array' ? $arrayFunc($props, $super) : $objectFunc($props, $super);
    return implode($delimeter, $result);
}

function base64_logo()
{
    return require 'base64logo.php';
}

if (!function_exists('globalFontSize')) {
    function globalFontSize()
    {
        $layout = LayoutBuilder::where('setting_label', "global_font_size")->where('user_id', auth()->id())->first();
        if ($layout) {
            if ($layout->applied_value == "default") {
                return null;
            } else {
                return $layout->applied_value;
            }
        } else {
            return null;
        }
    }
}

function formatAmount($amount)
{
    return number_format($amount, "2", ".", ",");
}
function priceFormat($price)
{
    $price = "$" . number_format($price, 2);
    return $price;
}

function get_file_type_info($extension)
{
    $type = Lookups::where('code', $extension)->first()->value ?? null;
    $rootLocation = "/assets/images/file-icon/";
    if (!$type) {
        return $rootLocation . "file.svg";
    }

    switch ($type) {
        case "Excel":
            return $rootLocation . "excel.svg";
            break;
        case "Pdf":
            return $rootLocation . "pdf.svg";
            break;
        case "Image":
            return $rootLocation . "jpg.svg";
            break;
        case "HTML":
            return $rootLocation . "html.svg";
            break;
        case "Json":
            return $rootLocation . "json.svg";
            break;
        case "Zip":
            return $rootLocation . "zip.svg";
            break;
        case "Doc":
            return $rootLocation . "doc.svg";
            break;
        case "Default":
            return $rootLocation . "file.svg";
            break;
    }
}

function others_comment($comment)
{
    return auth()->id() !== $comment->user_id;
}

/** move it to composer and cache it */
function priority_color()
{
    return Lookups::where(['is_deleted' => 0, 'code' => 'priority'])->select('value', 'description as color')
        ->get()
        ->flatmap(function ($x) {
            $y[strtolower($x->value)] = $x->color;
            return $y;
        })->toJson();
}

/**
 * date range formatter
 *
 * @param string|array $dateString
 * @param string $format
 * @return array range of dates
 */
function formatedDateRange($dateString, $format = 'Y-m-d'): array
{
    $dates = is_array($dateString) ? $dateString : explode('-', $dateString);
    return array_map(function ($date) use ($format) {
        return date_create($date)->format($format);
    }, $dates);
}

/**
 * convert throwable to readable string message
 *
 * @param \Throwable $th
 * @return string Readable string message
 */
function typecast(\Throwable $th): string
{
    $message = $th->getMessage();
    $line = $th->getLine();
    $file = $th->getFile();
    return "$message $file:$line";
}

/**
 * create sql query with bindings
 *
 * @param EloquentQueryBuilder|QueryBuilder $builder
 * @return void
 */
function to_sql($builder, bool $returnString = false)
{
    $query = $builder->toSql();
    $params = $builder->getBindings();
    for ($i = 0, $len = count($params); $i < $len; $i++) {
        $value = $params[$i];
        if (!is_numeric($value)) {
            $value = "'$value'";
        }
        $query = preg_replace('/\?/', $value, $query, 1);
    }
    return $returnString ? $query : dd($query);
}

function formatDateRange($daterange, $format = 'Y-m-d')
{
    $func = function ($cur) use ($format) {
        return date_create($cur)->format($format);
    };
    return array_map($func, explode(' - ', $daterange));
}

function cleaner($mapField, $data)
{
    $dataArr = [];
    foreach ($data as $d) {
        $singleRow = [];
        foreach ($mapField as $map) {
            $d = (object) $d;
            if (!isset($d->$map)) {
                $d->$map = '';
            }
            $singleRow[$map] = $d->$map;
        }
        array_push($dataArr, $singleRow);
    }
    return $dataArr;
}


function ajaxResponse($data, $element = [], $status = 200)
{
    $type = $status >= 400 ? 'error' : 'success';
    return response([compact('data', 'element', 'type')], $status);
}

function please_send_request($method, $uri, $data = array())
{
    $client = new \GuzzleHttp\Client();
    $properties = [
        'GET' => [
            'params' => $data,
        ],
        'POST' => [
            'form_params' => $data,
        ],
    ];
    $options = [
        'headers' => [
            'Accept' => 'application/json',
        ],
    ];
    $options = array_merge($options, $properties[$method]);
    return $client->request($method, $uri, $options);
}

/**
 * Human readable file size
 *
 * @param filesize $bytes
 * @param integer $decimals
 * @return string
 */
function human_filesize($file, $decimals = 2)
{
    if (!file_exists($file)) {
        return '';
    }
    $bytes = filesize($file);
    $sz = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
    $factor = floor((strlen($bytes) - 1) / 3);
    return sprintf("%.{$decimals}f", $bytes / pow(1024, $factor)) . ' ' . @$sz[$factor];
}

function ddd($item)
{
    dd($item->toArray());
}


function siteSettingValue($code, $default = null)
{
    $site_setting = SiteSettings::query()->where('code', $code)->where('is_deleted', 0)->first();
    return $site_setting ? $site_setting->value : $default;
}
function tool_has_role(...$roleName)
{
    $name = request('username', $_COOKIE['support_email'] ?? null);
    $user = cache()->remember("auth.$name", now()->addMinutes(1), function () use ($name) {
        return User::query()->whereName($name)->first();
    });
    if ($user) {
        foreach ($roleName as $checkRole) {
            if ($user->hasRole($checkRole))
                return true;
        }
    }
    return false;
}

function task_status($status_name = null, $key = null)
{
    if ($status_name === null) {
        $statuses = \Wowdash\Models\Lookup::query()->where('code', 'status')->where('is_deleted', 0)->orderBy('sequence_num')->get();
        throw_if($statuses->isEmpty(), new \Exception('Please run seeder before using task status'));
        return $statuses;
    }
    $status = \Wowdash\Models\Lookup::query()->where('code', 'status')->where('is_deleted', 0)->where('value', $status_name)->first();
    if (!$status)
        return null;
    return $key ? $status->$key : $status;
}

function tool_lookup($value, $code, $key = null)
{
    $status = Lookup::query()->where('code', $code)
        ->where('value', $value)
        ->where('is_deleted', 0);

    if ($key)
        return $status->value($key);

    return $status->first();
}
function tool_auth($key = null)
{
    $name = request('username', $_COOKIE['support_email'] ?? null);
    $user = cache()->remember("auth.$name", now()->addMinutes(1), function () use ($name) {
        return User::query()->whereName($name)->first();
    });
    if ($user) {
        return $key ? $user->$key : $user;
    }
    return false;
}

function nDate($date, $format = 'Y-m-d')
{
    return newDate($date, $format);
}
// function getUserProfile()
// {
//     $profile_img = User::where(['id' => auth()->id(), 'is_deleted' => 0])->with('avatar')->first();
//     // dd($profile_img);

//     if ($profile_img && $profile_img->avatar) {
//         // profile/response/' . $user['avatar']['id']
//         return 'profile/response/' . $profile_img->avatar->id;
//     }
//     return asset("assets/img/avatars/1.png");
// }

function getUserProfile()
{
    $user = User::where(['id' => auth()->id(), 'is_deleted' => 0])->with('avatar')->first();

    if ($user && $user->avatar) {
        return 'profile/response/' . $user->avatar->id;
    }

    // Generate initials
    $initials = strtoupper(substr($user->first_name, 0, 1) . substr($user->last_name, 0, 1));

    // Create a simple SVG placeholder
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100">
        <rect width="100" height="100" fill="#8f94fb"/>
        <text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle"
              font-size="40" fill="white" font-family="Arial, sans-serif">' . $initials . '</text>
    </svg>';

    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}


function co_no()
{
    return session('userdata.co_no', 1);
}

function formatLeisureTime($min)
{
    $hr = floor($min / 60);
    $day = floor($hr / 24);
    $remaining_hr = floor($hr % 24);
    $remaining_m = floor($min % 60);
    if ($day > 0) {
        return "{$day}d {$remaining_hr}h {$remaining_m}m";
    }
    if ($hr > 0) {
        return "{$hr}h {$remaining_m}m";
    }
    return floor($min) . 'm';
}


function auth_user()
{
    return User::query()->find(auth()->id());
}


function formatDuration($milliseconds)
{
    $totalSeconds = floor($milliseconds / 1000);
    $hours = floor($totalSeconds / 3600);
    $minutes = floor(($totalSeconds % 3600) / 60);

    return sprintf('%02d:%02d', $hours, $minutes);
}
function hasAdminPrivileges($id)
{
    return Role::where('id', $id)
        ->where('is_deleted', 0)
        ->whereIn('name', ['admin', 'superAdmin'])
        ->exists();
}
function getRoleName($id)
{
    return Role::where('id', $id)
        ->where('is_deleted', 0)
        ->value('label');
}
function getTimezone($id)
{
    return Hr::where('user_id', $id)
        ->where('is_deleted', 0)
        ->value('timezone');
}
