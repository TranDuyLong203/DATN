<?php
error_reporting(E_ALL);
ini_set('display_errors','1');

$bin = 'C:\Users\Long PC\Downloads\Release-25.12.0-0\poppler-25.12.0\Library\bin\pdftoppm.exe';

echo "<pre>";
echo shell_exec('cmd /c ""'.$bin.'" -v" 2>&1');
echo "</pre>";
