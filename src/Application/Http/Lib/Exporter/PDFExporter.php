<?php
namespace Wowdash\Http\Lib\Exporter;

use App\Lib\Capture\ScreenCapture;
use Illuminate\Support\Facades\Auth;

class PDFExporter implements Exportable
{
    protected $filename, $data, $field, $status = false, $file, $printview, $fileOriginalName;
    protected $folder = 'reports';
    protected $orientation = 'landscape';
    public static $locationFolder = 'reports';
    /**
     * CSVExporter constructor.
     * @param $filename
     * @param $data
     */
    public function __construct($data, $field, $blade, $filename = '', $orientation = 'landscape')
    {
        $filename = $filename == '' ? random_string() : $filename;
        $this->filename = $filename;
        $this->data = $data;
        $this->field = $field;
        $this->printview = 'default.print.' . $blade;
        $this->orientation = $orientation;
    }

    /**
     * @return $this
     */
    public function export()
    {
        $fields = $this->field;
        $datas = $this->data;
        $content = view($this->printview, compact('fields', 'datas'));
        $this->file = $this->makePdf($content);
        $this->status = true;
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

    /*
     *
     *   Get  the filename only : rakesh shrestha
     *
     */

    public function getFileName()
    {
        return $this->fileOriginalName;
    }

    public function makePdf($content)
    {
        $screenCapture = new ScreenCapture();
        $unq_id = md5(uniqid());
        $this->fileOriginalName = $unq_id;

        $abPath = storage_path($this->folder . DIRECTORY_SEPARATOR);
        if (!is_dir(storage_path($this->folder))) {
            mkdir($abPath, 777);
        }

        $fullPath = $path = $abPath.$unq_id.'.pdf';
        // storage_path($this->folder . DIRECTORY_SEPARATOR . $unq_id . '.pdf');

        $path = $screenCapture->load($content, $this->orientation, $fullPath);

        //$path = str_replace($abPath, '', $path);
        return $path;
    }

    public static function pdfExport($field, $data, $fileName, $mode, $blade = false)
    {
        if (!file_exists(storage_path(self::$locationFolder))) {
            mkdir(storage_path(self::$locationFolder), 0777, true);
        }
        $path = storage_path(self::$locationFolder);

        // $name = str_replace(' ', '_', Auth::user()->member->fullname(true));
        $name = Auth::user()->name ?? 'job';
        $fileName = $fileName . date('_Ymd_His_') . $name . uniqid(microtime(true)) . '.pdf';
        $fullPath = $path . DIRECTORY_SEPARATOR . $fileName;

        $view = view($blade ?: 'default.print.reportPdf', array(
            'data' => $data,
            'datas' => $data,
            'field' => $field
        ));
        $screenCapture = new ScreenCapture();
        $path = $screenCapture->load($view, $mode, $fullPath);
        return $fileName;
    }

    public static function setFolder($folder){
        self::$locationFolder = $folder;
        return self::class;
    }

    public function setNonStaticFolder($folder){
        $this->folder = $folder;
        return $this;
    }

    
}
