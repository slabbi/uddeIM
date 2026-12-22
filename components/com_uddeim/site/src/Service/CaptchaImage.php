<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Site\Service;

defined('_JEXEC') or die;

use Joomla\Session\SessionInterface;

/*
 * File: CaptchaSecurityImages.php - Class: CaptchaSecurityImages
 * Author: Simon Jarvis
 * Copyright: 2006 Simon Jarvis
 * Date: 03/08/06
 * Updated: 07/02/07
 * Requirements: PHP 4/5 with GD and FreeType libraries
 * Link: http://www.white-hat-web-design.co.uk/articles/php-captcha.php
 *
 * This program is free software; you can redistribute it and/or
 * modify it under the terms of the GNU General Public License
 * as published by the Free Software Foundation; either version 2
 * of the License, or (at your option) any later version.
 */
class CaptchaImage
{
    private const POSSIBLE_CHARACTERS = '23456789bcdefghjkmnpqrstvwxyzABCEFGHKMNPRSTUVWXYZ';

    public function __construct(
        private SessionInterface $session,
        private string $fontPath
    ) {
    }

    public function generate(int $characters): string
    {
        if ($characters < 1) {
            throw new \InvalidArgumentException('CAPTCHA length must be greater than zero.');
        }

        $code = $this->generateCode($characters);
        $this->session->set('security_code', strtolower($code));

        $width = $characters * 20;
        $height = 30;
        $fontSize = $height * 0.8;
        $image = imagecreate($width, $height);

        if ($image === false) {
            throw new \RuntimeException('Could not initialize the CAPTCHA image.');
        }

        $backgroundColor = imagecolorallocate($image, 255, 255, 255);
        $textColor = imagecolorallocate($image, 20, 40, 100);
        $noiseColor = imagecolorallocate($image, 100, 120, 180);

        for ($i = 0; $i < ($width * $height) / 3; $i++) {
            imagefilledellipse($image, mt_rand(0, $width), mt_rand(0, $height), 1, 1, $noiseColor);
        }

        for ($i = 0; $i < ($width * $height) / 150; $i++) {
            imageline($image, mt_rand(0, $width), mt_rand(0, $height), mt_rand(0, $width), mt_rand(0, $height), $noiseColor);
        }

        $textBox = imageftbbox($fontSize, 0, $this->fontPath, $code);

        if ($textBox === false) {
            imagedestroy($image);
            throw new \RuntimeException('Could not measure the CAPTCHA text.');
        }

        $x = (int) (($width - $textBox[4]) / 2);
        $y = (int) (($height - $textBox[5]) / 2);

        if (imagefttext($image, $fontSize, 0, $x, $y, $textColor, $this->fontPath, $code) === false) {
            imagedestroy($image);
            throw new \RuntimeException('Could not render the CAPTCHA text.');
        }

        ob_start();
        $imageCreated = imagejpeg($image);
        $imageData = ob_get_clean();
        imagedestroy($image);

        if (!$imageCreated || !is_string($imageData)) {
            throw new \RuntimeException('Could not encode the CAPTCHA image.');
        }

        return base64_encode($imageData);
    }

    private function generateCode(int $characters): string
    {
        $code = '';
        $maxIndex = strlen(self::POSSIBLE_CHARACTERS) - 1;

        for ($i = 0; $i < $characters; $i++) {
            $code .= self::POSSIBLE_CHARACTERS[mt_rand(0, $maxIndex)];
        }

        return $code;
    }
}
