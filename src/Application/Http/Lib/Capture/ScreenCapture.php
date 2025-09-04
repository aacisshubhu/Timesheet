<?php


namespace Wowdash\Http\Lib\Capture;

use Exception;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\Process;

class ScreenCapture
{
    private $layout;
    private $pdf;
    private $data = [
        'format' => 'A4', // 'A4', 'A3', 'A5', 'Legal', 'Letter', 'Tabloid'
        'orientation' => 'portrait', // 'portrait', 'landscape'
        'margin' => [
            'top' => '1cm',
            'right' => '2cm',
            'bottom' => '1cm',
            'left' => '2cm'
        ],
    ];

    public function __construct($data = [])
    {
        $this->layout = config('site.template');
        $this->data = array_merge_recursive($this->data, $data);
    }

    public static function signatureFooter($signature)
    {
        return [
            'browser' => $signature->browser,
            'is_mobile' => $signature->device == 'mobile',
            'fingerprint' => $signature->fingerprint,
            'date' => date('m/d/Y'),
            'ip' => request()->ip(),
            'os' => $signature->operating_system,
            'margin' => [
                'bottom' => '0cm',
            ],
            'footer' => [
                'height' => '1.5cm',
                'contents' => 'function(data) {
                return "<hr style=\"margin: 0\"><span style=\"font-size: 11px;\">Signature Details: <br>"+
                "Date: " + data.date + " &nbsp; IP:" + data.ip + " &nbsp; Browser: " + data.browser +
                " &nbsp; Device: "+ (data.is_mobile?"Mobile":"PC") +
                " &nbsp; Fingerprint: " + data.fingerprint + " &nbsp; OS: " + data.os + "</span>";
                +"</span>";
           }',
            ]
        ];
    }

    /**
     * @param $view
     * @return string
     */
    public function load($view, $mode = 'portrait', $path = '')
    {
        $time = strlen($view) / 180000;
        // dd($time);
        $time = number_format($time, 0) * 1000;
        if (strlen($view) < 180000) {
            $time = 1000;
        }
        $this->pdf = $this->captureImage($view, $mode, $path, $time);
        return $this->pdf;
        //$this->response('export.pdf');
    }

    /**
     * @param $filename
     */
    public function response($filename)
    {

        $response = new Response(file_get_contents($this->pdf), 200, [
            'Content-Description' => 'File Transfer',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Transfer-Encoding' => 'binary',
            'Content-Type' => 'application/pdf'
        ]);
        //

        //return $response->send();
    }

    /**
     * @param $view
     * @return string
     */
    private function captureImage($view, $mode, $path, $time)
    {
        $filePath = $this->writeFile($view, $path);

        //$thisfileP>phantomProcess($path)->setTimeout(10)->mustRun();
        $this->phantomProcess($filePath, $mode, $time);
        return $filePath;
    }

    /**
     * @param $view
     * @return string
     */
    private function writeFile($view, $path = '')
    {
        if ($path == '')
            $path = storage_path('uploads' . DIRECTORY_SEPARATOR . md5(uniqid()) . '.pdf');
        file_put_contents($path, $view);
        return $path;
    }

    /**
     * @param $path
     * @return Process
     */
    private function phantomProcess($path, $mode, $time)
    {
        $phontomjsPath = null;
        // src\Http\Lib\Capture\footer_capture.js
        $app_path=base_path('vendor/systha/wowdash//src/Http');
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $phontomjsPath = $app_path . DIRECTORY_SEPARATOR . 'Lib' . DIRECTORY_SEPARATOR . 'Capture' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'phantomjs ';
        } elseif (strtoupper(substr(PHP_OS, 0, 3)) === 'MAC') {
            $phontomjsPath = '/usr/local/bin/phantomjs ';
        } elseif (strtoupper(substr(PHP_OS, 0, 5)) === 'LINUX') {
            $phontomjsPath = '/usr/local/bin/phantomjs ';
        } else {
            // ..
        }

        if($phontomjsPath === null) {
            throw new Exception('phantomjs is not installed for pdf generation');
        }

        $command = $phontomjsPath . $app_path . DIRECTORY_SEPARATOR . 'Lib' . DIRECTORY_SEPARATOR . 'Capture' . DIRECTORY_SEPARATOR . 'footer_capture.js ' . $path;
// dd($command);
        if (is_array($mode)) :
            $command = $phontomjsPath . $app_path . DIRECTORY_SEPARATOR . 'Lib' . DIRECTORY_SEPARATOR . 'Capture' . DIRECTORY_SEPARATOR . 'timeCapture.js ' . $path . " $time";
        elseif ($mode == 'landscape') :
            $command = $phontomjsPath . $app_path . DIRECTORY_SEPARATOR . 'Lib' . DIRECTORY_SEPARATOR . 'Capture' . DIRECTORY_SEPARATOR . 'capture.js ' . $path;
        elseif ($mode == 'no_footer') :
            $command = $phontomjsPath . $app_path . DIRECTORY_SEPARATOR . 'Lib' . DIRECTORY_SEPARATOR . 'Capture' . DIRECTORY_SEPARATOR . 'newcapture.js ' . $path;
        elseif ($mode == 'versioned_footer') :
            $command = $phontomjsPath . $app_path . DIRECTORY_SEPARATOR . 'Lib' . DIRECTORY_SEPARATOR . 'Capture' . DIRECTORY_SEPARATOR . 'version_footer.js ' . $path;
        elseif ($mode == 'versioned_footer1') :
            $command = $phontomjsPath . $app_path . DIRECTORY_SEPARATOR . 'Lib' . DIRECTORY_SEPARATOR . 'Capture' . DIRECTORY_SEPARATOR . 'version_footer1.js ' . $path;
        endif;
        if ($mode == 'progress_report_supplement') {
            $command = $phontomjsPath . $app_path . DIRECTORY_SEPARATOR . 'Lib' . DIRECTORY_SEPARATOR . 'Capture' . DIRECTORY_SEPARATOR . 'progress_report_supplement.js ' . $path;
            if (!empty($this->data)) {
                $command .= ' "' . implode('" "', $this->data) . '"';
            }
        }
        elseif ($mode == 'custom') {
            $command = $phontomjsPath . app_path('Lib/Capture/custom.js ') . $path;
            $time = time();
            is_dir(storage_path('logs/capture')) || mkdir(storage_path('logs/capture'), 0777, true);
            file_put_contents($data = storage_path("logs/capture/data-$time.log"), json_encode($this->data, JSON_PRETTY_PRINT));
            $command .= " $data";
        }
//        dd($command);
        shell_exec($command);
    }
}
