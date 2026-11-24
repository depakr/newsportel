<?php



class ImageManipulation {

    public $imageExt;
    public $uploadedImage;
    public $imageWidth;
    public $imageHeight;
    public $defaultWidth;
    public $defaultHeight;
    private $directory;
    private $thumb_width;
    private $thumb_height;
    public $mime;

    function __construct() {
        $this->check_gd();
    }

    private function check_gd() {

        if (!function_exists('gd_info')) {

            die('ERROR: Please Enable The GD Library And Try Again.');
        }
    }

    public function validate_image() {
        if ($this->imageWidth == '' || $this->imageHeight == '') {
            return FALSE;
        } elseif ($this->is_valid_extension() === FALSE) {
            return FALSE;
        } else {
            return TRUE;
        }
    }

    private function is_valid_extension() {
        $validExt = array('bmp' => 'image/bmp',
            'cod' => 'image/cis-cod',
            'gif' => 'image/gif',
            'ief' => 'image/ief',
            'png' => 'image/png',
            'jpeg' => 'image/jpeg',
            'jpg' => 'image/jpeg',
            'jfif' => 'image/pipeg',
            'svg' => 'image/svg+xml',
            'tif' => 'image/tiff',
            'tiff' => 'image/tiff',
            'ras' => 'image/x-cmu-raster',
            'cmx' => 'image/x-cmx',
            'ico' => 'image/x-icon');
        if (in_array($this->mime, $validExt)) {
            $ext = array_keys($validExt, $this->mime);
            $this->imageExt = '.' . $ext[0];
            //$this->view_config();
            return TRUE;
        } else {
            return FALSE;
        }
    }

    public function upload_image($file_data) {

        $tmp_name = $file_data['tmp_name'];
        $error = $file_data['error'];
        $image_info = getimagesize($tmp_name);
        $this->imageWidth = isset($image_info[0]) ? $image_info[0] : 0;
        $this->imageHeight = isset($image_info[1]) ? $image_info[1] : 0;
        $this->mime = isset($image_info['mime']) ? $image_info['mime'] : '';
        //Validate Image
        if ($this->validate_image() === TRUE) {
            // Ensure upload directory exists
            if (!is_dir($this->directory)) {
                @mkdir($this->directory, 0755, true);
            }
            $rand = rand();
            $this->uploadedImage = substr($rand . str_replace(' ', '-', $file_data['name']), 0, -4); //die();
            @move_uploaded_file($tmp_name, $this->directory . $this->uploadedImage . $this->imageExt);

            if (file_exists($this->directory . $this->uploadedImage . $this->imageExt)) {
                $this->optimizeUploadedOriginal();
                $this->check_thumbnail_length();
            } else {
                die('The image Cannot be uploaded');
            }

            return $this->uploadedImage . $this->imageExt;
        } else {
            //die('The image Cannot be uploaded. Not an image');
        }
    }

    private function optimizeUploadedOriginal() {
        $image_file = $this->directory . $this->uploadedImage . $this->imageExt;
        $ext = strtolower(substr($this->imageExt, 1));
        if (!is_file($image_file) || ($ext !== 'jpg' && $ext !== 'jpeg')) {
            return;
        }
        if (!function_exists('imagecreatefromjpeg') || !function_exists('imagejpeg')) {
            return;
        }
        $src = @imagecreatefromjpeg($image_file);
        if ($src === false) {
            return;
        }
        @imagejpeg($src, $image_file, 92);
        @imagedestroy($src);
    }

    private function check_thumbnail_length() {
        if (is_array($this->thumb_width)) {
            // echo 'Multiple Dimension Thumbnail';            die();
            $width_array = $this->thumb_width;
            $height_array = $this->thumb_height;
            $no_of_thumb = count($width_array);
            for ($i = 0; $i < $no_of_thumb; $i++) {
                $this->thumb_width = (int) $width_array[$i];
                if ($this->thumb_width <= 0) {
                    continue;
                }
                if (is_array($height_array) && isset($height_array[$i]) && (int) $height_array[$i] > 0) {
                    $this->thumb_height = (int) $height_array[$i];
                } else {
                    $this->thumb_height = '';
                }
                $this->generate_arr_thumbnail();
                $this->thumb_height = '';
            }
            $this->thumb_width = $width_array;
        } else {
            //echo 'Single Dimension Thumbnail'; die();
            $this->generate_thumbnail();
        }
    }

    private function check_folder() {
        if (!file_exists($this->directory)) {
            $structure = mkdir($this->directory . 'thumbs/');
            if (!file_exists()) {
                die('Failed to create folders...');
            }
        } else {

            return TRUE;
        }
    }

    private function check_arr_folder() {
        if (is_dir($this->directory)) {
            $structure = $this->directory;
            if (is_dir($structure)) {
                if(is_dir($structure . 'thumb' . $this->thumb_width . '/')){
                    return TRUE;                    
                }else{
                    mkdir($structure . 'thumb' . $this->thumb_width . '/', 0777, true);
                }
                
            }
        } else {
            echo 'Directory Not Found';
        }
    }

    private function generate_arr_thumbnail() {
        $tw = (int) $this->thumb_width;
        if ($tw <= 0) {
            return;
        }
        $this->check_arr_folder();
        //if ($this->check_arr_folder() == TRUE) {
            $image_file = $this->directory . $this->uploadedImage . $this->imageExt;
            if (file_exists($image_file)) {
                //echo $image_file;
                $functionName = 'imagecreatefrom' . substr($this->imageExt, 1);
                $c_function = 'imagepng'; ///'image'.substr($this->imageExt,1);
                $src_image = $functionName($image_file);
                if ($src_image === false) {
                    return;
                }
                if ($this->thumb_height == '' || (int) $this->thumb_height <= 0) {
                    $this->calculate_thumbnail_height();
                }
                $th = (int) $this->thumb_height;
                if ($th <= 0) {
                    $th = 1;
                }
             
                $dst_image = imagecreatetruecolor($tw, $th);
                imagecopyresampled($dst_image, $src_image, 0, 0, 0, 0, $tw, $th, $this->imageWidth, $this->imageHeight);

                $path = 'thumb' . $tw;
                $thumb_path = $this->directory . $path . '/' . $this->uploadedImage . $this->imageExt;
                $ext = strtolower(substr($this->imageExt, 1));
                $saved = false;
                if ($ext === 'png') {
                    $saved = imagepng($dst_image, $thumb_path, 9);
                } elseif ($ext === 'jpg' || $ext === 'jpeg') {
                    $saved = imagejpeg($dst_image, $thumb_path, 92);
                } elseif ($ext === 'gif') {
                    $saved = imagegif($dst_image, $thumb_path);
                } else {
                    $saved = imagepng($dst_image, $thumb_path, 9);
                }
                @imagedestroy($dst_image);
                @imagedestroy($src_image);
                if (!$saved) {
                    echo 'Thumbnail Not Created';
                }
            } else {
                echo 'file not found';
            }
        //} else {
         //   echo 'thumb is not created';
          //  die();
        //}
    }

    private function generate_thumbnail() {
        $image_file = $this->directory . $this->uploadedImage . $this->imageExt;
        if (file_exists($image_file)) {
            $ext = strtolower(substr($this->imageExt, 1));
            $createFunc = 'imagecreatefrom' . ($ext === 'jpg' ? 'jpeg' : $ext);
            if (!function_exists($createFunc)) {
                return;
            }
            $src_image = $createFunc($image_file);
            if ($src_image === false) {
                return;
            }
            if ($this->thumb_height == '' || (int) $this->thumb_height <= 0) {
                $this->calculate_thumbnail_height();
            }
            $tw = (int) $this->thumb_width;
            $th = (int) $this->thumb_height;
            if ($tw <= 0) {
                @imagedestroy($src_image);
                return;
            }
            if ($th <= 0) {
                $th = 1;
            }
            $dst_image = imagecreatetruecolor($tw, $th);
            if ($dst_image === false) {
                @imagedestroy($src_image);
                return;
            }
            imagecopyresampled($dst_image, $src_image, 0, 0, 0, 0, $tw, $th, $this->imageWidth, $this->imageHeight);

            $thumb_dir = $this->directory . 'thumbs/';
            if (!is_dir($thumb_dir)) {
                @mkdir($thumb_dir, 0755, true);
            }
            $thumb_path = $thumb_dir . $this->uploadedImage . $this->imageExt;
            $saved = false;
            if ($ext === 'png') {
                $saved = imagepng($dst_image, $thumb_path, 9);
            } elseif ($ext === 'jpg' || $ext === 'jpeg') {
                $saved = imagejpeg($dst_image, $thumb_path, 92);
            } elseif ($ext === 'gif') {
                $saved = imagegif($dst_image, $thumb_path);
            } else {
                $saved = imagepng($dst_image, $thumb_path, 9);
            }
            @imagedestroy($dst_image);
            @imagedestroy($src_image);
            if (!$saved) {
                echo 'Thumbnail Not Created';
            }
        } else {
            echo 'file not found';
        }
    }

    private function calculate_thumbnail_height() {
        $w = (float) $this->imageWidth;
        $h = (float) $this->imageHeight;
        $tw = (float) $this->thumb_width;
        if ($w <= 0 || $h <= 0 || $tw <= 0) {
            $this->thumb_height = 1;
            return;
        }
        $ratio = $w / $h;
        $this->thumb_height = (int) ceil($tw / $ratio);
    }

    public function upload_multiple_image($multiple) {

        foreach ($multiple['name'] as $key => $val) {
            $image_data['name'] = $val;
            $image_data['tmp_name'] = $multiple['tmp_name'][$key];
            $image_data['type'] = $multiple['type'][$key];
            $image_data['error'] = $multiple['error'][$key];
            $image_data['size'] = $multiple['size'][$key];
            $uploaded_files[] = $this->upload_image($image_data);
        }
        return $uploaded_files;
    }

    public function configure($config_data) {
        if (is_array($config_data)) {

            $class_vars = get_class_vars(get_class());

            foreach ($config_data as $key => $val) {

                if (array_key_exists($key, $class_vars)) {
                    //echo $key.'=>'.$val;    
                    $this->$key = $val;
                }
            }
            //$this->view_config();    
        }
    }

    public function view_config() {

        $class_vars = get_class_vars(get_class());

        foreach ($class_vars as $key => $val) {

            echo $key . '=>' . $this->$key . '<br />';
        }
    }

    /**
     * Advertisement upload: preserves original format (GIF/WebP animation kept).
     * Copies the original file to directory/ and directory/thumbs/ for admin preview.
     */
    /**
     * Page / footer logo: preserves format; copy to thumbs/ for admin preview.
     */
    public function upload_page_logo($file_data) {
        return $this->upload_advertisement_original($file_data);
    }

    public function upload_advertisement_original($file_data) {
        if (!isset($file_data['error']) || $file_data['error'] !== UPLOAD_ERR_OK) {
            return '';
        }
        $allowedExt = array('gif', 'png', 'jpg', 'jpeg', 'webp', 'bmp', 'svg');
        $origName = isset($file_data['name']) ? $file_data['name'] : 'ad';
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            return '';
        }
        $dir = rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $this->directory), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $thumbDir = $dir . 'thumbs' . DIRECTORY_SEPARATOR;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!is_dir($thumbDir)) {
            @mkdir($thumbDir, 0755, true);
        }
        $base = preg_replace('/[^a-zA-Z0-9._-]+/', '-', pathinfo($origName, PATHINFO_FILENAME));
        if ($base === '' || $base === '-') {
            $base = 'ad';
        }
        $filename = substr($base, 0, 80) . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        $dest = $dir . $filename;
        if (!@move_uploaded_file($file_data['tmp_name'], $dest)) {
            return '';
        }
        @copy($dest, $thumbDir . $filename);
        return $filename;
    }

    static function generateClass($config_data = NULL) {

        $ob = new ImageManipulation(1, 2);
        $ob->configure($config_data);
        return $ob;
    }

}

//End Of Class
?>