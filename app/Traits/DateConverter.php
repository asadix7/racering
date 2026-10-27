<?php

namespace App\Traits;


use Morilog\Jalali\Jalalian;

trait DateConverter{


    private function convertToGregorianDate($date)
    {
        $jalaliDate = $this->convert($date);
        // accepts Y-m-d, Y/m/d and values with a time prefix (e.g. "12:30 1405/8/5")
        preg_match('/(\d{4})\D+(\d{1,2})\D+(\d{1,2})/', $jalaliDate, $m);
        [, $year, $month, $day] = $m + [null, null, null, null];
        return (new Jalalian((int) $year, (int) $month, (int) $day))->toCarbon();
    }
    private function convert($string)
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

        $num                  = range(0, 9);
        $convertedPersianNums = str_replace($persian, $num, $string);
        $englishNumbersOnly   = str_replace($arabic, $num, $convertedPersianNums);

        return $englishNumbersOnly;
    }

}