<?php


namespace Wowdash\Http\Lib\Exporter;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;


class CSVExporter implements Exportable
{

    protected $filename, $data, $field, $status = false, $file;
    /**
     * @var string
     */
    protected $folder = 'reports';

    public static $locationFolder = 'reports';

    /**
     * CSVExporter constructor.
     * @param $data
     * @param $field
     * @param string $filename
     */
    public function __construct($data, $field, $filename = '')
    {
        $filename = $filename == '' ? random_string() : $filename;
        $this->filename = $filename;
        $this->data = $data;
        $this->field = $field;
    }

    /**
     * @return $this
     * @throws \Exception
     */
    public function export()
    {
        $path = storage_path($this->folder);

        $fileName = $this->filename . uniqid(date('_Y_m_d_')) . '.csv';
        $fullPath = $path . DIRECTORY_SEPARATOR . $fileName;
        if (!is_dir($path)) {
            mkdir($path, 777);
        }
        try {
            $file = fopen($fullPath, 'w');
            if (isset($this->data['request'])) {
                foreach ($this->data['request'] as $key => $rdata) {
                    if (!is_array($rdata)) {
                        $reqdata = $this->data['request'];
                        isset($reqdata) ? fputcsv($file, [$key, $rdata]) : null;
                    }
                }

                isset($reqdata) ? fputcsv($file, []) : null;
            }

            $hasArray = false;
            foreach ($this->field as $f) {
                if (is_array($f)) {
                    $hasArray = true;
                    break;
                }
            }

            if (!$hasArray) {
                fputcsv($file, $this->field);
            } else {
                foreach ($this->field as $fields) {
                    fputcsv($file, $fields);
                }

            }

            foreach ($this->data as $key => $d) {
                if ($key !== 'request' && $key !== 'table' && !is_string($d)) {
                    fputcsv($file, (array) $d);
                }

            }
            fclose($file);
            $this->status = true;
            $this->file = $fullPath;

        } catch (\Exception $e) {
            $this->status = false;
            throw $e;
        }
        return $this;
    }

    /**
     * @return mixed
     * @throws \Exception
     */
    public function getFile()
    {
        if ($this->status) {
            return $this->file;
        }
        throw new \Exception('File not Formed Status with name ' . $this->filename);
    }

    /**
     * @param array $field
     * @param $data
     * @param $fileName
     * @return bool|string
     */
    public static function arrayToCSV($field, $data, $fileName, array $header = [])
    {
        if (!file_exists(storage_path(self::$locationFolder))) {
            mkdir(storage_path(self::$locationFolder), 0777, true);
        }
        $path = storage_path(self::$locationFolder);

        $tempFile = $fileName;

        // $fileName = $fileName . uniqid(date('_Y_m_d_H_i_s_')) . '.csv';
        $name = Auth::user()->name;
        $fileName = $fileName . date('_Ymd_His_') . $name . '.csv';

        $fullPath = $path . DIRECTORY_SEPARATOR . $fileName;

        try {
            $file = fopen($fullPath, 'w');

            if(!empty($header)) {
                fputcsv($file, $header);
            } elseif(array_key_exists('table', $data)) {
                fputcsv($file, [$data['table']]);
                fputcsv($file, []);
            }
            unset($data['table']);

            if (array_key_exists('request', $data)) {
                $criteria = $data['request'];
                unset($data['request']);
                fputcsv($file, ['Search Criteria', 'Value']);
                foreach ($criteria as $key => $value) {
                    if (is_array($value) && count($value) > 0) {
//                        fputcsv($file, array_merge([$key], $value));
//                        continue;
                        $value = implode(', ', $value);
                    }

                    fputcsv($file, [$key, $value]);
                }
                fputcsv($file, []);
            }

            if (is_array($field)) {
                fputcsv($file, $field);
            }

            foreach ($data as $d) {
                if (is_array($d)) {
                    fputcsv($file, $d);
                }

            }
            fclose($file);
            return $fileName;
        } catch (\Exception $e) {
            Log::error($e->getMessage(), [
                'context' => 'csv export', 'file' => $e->getFile(), 'line' => $e->getLine(),
            ]);
            return false;
        }
    }

    public static function setFolder($folder){
        self::$locationFolder = $folder;
        return self::class;
    }

    public function setNonStaticFolder($folder){
        $this->folder = $folder;
        return $this;
    }

    /**
     * @param array $field
     * @param $data
     * @param $fileName
     * @return bool|string
     */
    public static function highVolumeSpreadSheet(array $codes, array $field, $data, $fileName)
    {
        if (!file_exists(storage_path('reports'))) {
            mkdir(storage_path('reports'), 0777, true);
        }
        $path = storage_path('reports');

        $fileName = $fileName . uniqid(date('_Y_m_d_H_i_s_')) . '.csv';
        $fullPath = $path . DIRECTORY_SEPARATOR . $fileName;

        try {
            $file = fopen($fullPath, 'w');

            if (array_key_exists('request', $data)) {
                $criteria = $data['request'];
                unset($data['request']);
                fputcsv($file, ['Search Criteria', 'Value']);
                foreach ($criteria as $key => $value) {
                    if (is_array($value) && count($value) > 0) {
                        $value = implode(',', $value);
                    }

                    fputcsv($file, [$key, $value]);
                }
            }
            fputcsv($file, []);
            $c = ["", ""];
            $codes = array_merge($c, $codes);
            $field = array_merge($c, $field);
            fputcsv($file, $codes);
            fputcsv($file, $field);
            foreach ($data as $d) {
                $d = array_merge($c, $d);
                if (!is_string($d)) {
                    fputcsv($file, $d);
                }

            }
            fclose($file);
            return $fileName;
        } catch (\Exception $e) {
            return false;
        }
    }

}
