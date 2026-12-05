<?php
// При использовании в интернете нужно сделать авторизацию!

mb_internal_encoding("UTF-8");
$internal_enc = mb_internal_encoding();
mb_regex_encoding("utf-8");

header('Content-type: text/html; charset=utf-8');

/****  Обнуляем опасные переменные:  ****/
$use_parol = true;

require_once 'configuration.php';


$true_IP = '127.0.0.1';

if ($_SERVER['REMOTE_ADDR'] !== $true_IP || $_SERVER['SERVER_ADDR'] !== $true_IP) {
    die(('Допускается генерация 6-значных кодов для двухфакторной авторизации только при запросе с локального сервера.'));
}

$filename_DOMEN = 'what_domen.php'; // Файл, содержащий переменную - URL (домен), для которого будет проводиться тестирование прокси-серверов (Не нужно? +++ )


$filename = __DIR__ . '/' . FIND_DOMEN_SAVEDDOMENS;
$domens_secrets_Arr = file($filename);
$domens_secrets_Arr = array_map(function ($value) {
    return trim($value);
}, $domens_secrets_Arr);


$domens_Arr = array_map(function ($val) { // Массив только доменов (без секр. кодов)
    $d_Arr = explode(';', $val);

    return $d_Arr[0];
}, $domens_secrets_Arr);

$secrets_Arr = array_map(function ($val) { // Массив только секр. кодов
    $s_Arr = explode(';', $val);

    return $s_Arr[1];
}, $domens_secrets_Arr);


$domens_secrets_Ass_Arr = array_combine($domens_Arr, $secrets_Arr);


if (!isset($_REQUEST['domen_to_SAVE']) && !isset($_REQUEST['domen_secret_to_EXTRACT']) && !isset($_REQUEST['domen_to_DELETE'])) {
    die('Недопустимый запрос.');
}

if ($use_parol && !isset($_REQUEST['parol'])) {
    die('Введите пароль');
}
if ($use_parol && strlen($_REQUEST['parol']) > 100) {
    die('Пароль не может быть длиннее 100 символов');
}

$parol = $_REQUEST['parol'];

// Проверяем пароль
if ($use_parol && md5($parol . $salt) !== $hash_parol) {
    die('Неверный пароль');
}


// 1. Сохранение домена и секретного шифрованного ключа в файле
if (isset($_REQUEST['domen_to_SAVE'])) {
    if (strlen($_REQUEST['domen_to_SAVE']) > $domen_len) {
        die('Слишком длинное имя домена (более ' . $domen_len . ' символов).');
    } else {

        if (!isset($_REQUEST['sekret_code'])) {
            die('Ошибка: секретный код отсутствует в запросе браузера.');
        }
        if (strlen($_REQUEST['sekret_code']) > $secret_len) {
            die('Секретный код слишком длинный (длиннее ' . $secret_len . ' символов), что недопустимо. Введите код заново.');
        }
        if (preg_match('/^[^A-Za-z0-9_-]+$/', $_REQUEST['sekret_code'])) {
            die('Секретный код содержит недопустимые символы. Введите корректный код.');
        }

        $flag_OK = false;
        $flag_DOMEN = false;

        $domen_to_SAVE = preg_replace('/[^\da-z_.-]+/i', '', $_REQUEST['domen_to_SAVE']);
        $sekret_code = $_REQUEST['sekret_code'];


        if (in_array($domen_to_SAVE, $domens_Arr)) { // Если такой домен в списке есть, то вначале удаляем его
            $domens_Arr = array_diff($domens_Arr, array($domen_to_SAVE));

            $str = '';
            foreach ($domens_Arr as $item) {
                $str .= $item . ';' . $domens_secrets_Ass_Arr[$item] . PHP_EOL; // Уже без учета только что удаленного домена (одного или нескольких одинаковых)
            }
            $mes = 'Для домена <b>' . $domen_to_SAVE . '</b> успешно обновлен шифрованный секретный ключ. Для этого домена создаются 6-значные текущие цифровые коды для двухфакторной авторизации с учетом текущего секретного ключа.';
        } else {
            $str = implode(PHP_EOL, $domens_secrets_Arr);
            $mes = 'Домен <b>' . $domen_to_SAVE . '</b> успешно сохранен в списке сохраненных доменов. Для этого домена создаются 6-значные текущие цифровые коды для двухфакторной авторизации с учетом введенного секретного ключа.';
        }

        $str = $domen_to_SAVE . ';' . $sekret_code . PHP_EOL . $str; // Добавляем домен с текущим секретным шифрованным кодом (старый ключ, если был, удален вместе с доменом)

        $rezult = domens_SAVE($filename, $str);
        if ($rezult) {
            echo $rezult . PHP_EOL . 'Не получилось сохранить доменное имя и секретный код. Попробуйте повторить операцию.';
        } else {
            echo $mes;
            $flag_OK = true;
            $flag_DOMEN = true;
        }

        if ($flag_OK) {
            echo '<script>//SAVING_OK;' . $domen_to_SAVE . ';' . $sekret_code . '</script>';
        }

    }
}

// 2. Удаление домена и секретного шифрованного ключа из файла
if (isset($_REQUEST['domen_to_DELETE'])) {
    if (strlen($_REQUEST['domen_to_DELETE']) > $domen_len) {
        die('Слишком длинное имя домена (более ' . $domen_len . ' символов).');
    } else {
        $flag_OK = false;

        $domen_to_DELETE = $_REQUEST['domen_to_DELETE'];

        if (in_array($domen_to_DELETE, $domens_Arr)) { // Если такой домен есть в списке, то удаляем его
            $domens_Arr = array_diff($domens_Arr, array($domen_to_DELETE));

            $str = '';
            foreach ($domens_Arr as $item) {
                $str .= $item . ';' . $domens_secrets_Ass_Arr[$item] . PHP_EOL;
            }

            $rezult = domens_SAVE($filename, $str); // Сохраняем оставшийся список доменов
            if ($rezult) {
                echo $rezult . PHP_EOL . 'Не получилось удалить доменное имя из списка. Попробуйте повторить операцию.';
            } else {
                echo 'Домен <b>' . $domen_to_DELETE . '</b> успешно удален из списка использованных доменов.';
                $flag_OK = true;
            }

        } else {
            echo 'Домен <b>' . $domen_to_DELETE . '</b> уже был удален ранее.';
        }

        if ($flag_OK) {
            echo '<script>//DELETING_OK;' . $domen_to_DELETE . '</script>';
        }
    }
}

// 3. Извлечение зашифрованного секретного ключа для заданного домена
if (isset($_REQUEST['domen_secret_to_EXTRACT'])) {
    if (strlen($_REQUEST['domen_secret_to_EXTRACT']) > $domen_len) {
        die('Слишком длинное имя домена (более ' . $domen_len . ' символов).');
    }

    $domen_to_EXTRACT = preg_replace('/[^\da-z_.-]+/i', '', $_REQUEST['domen_secret_to_EXTRACT']);

    if (!in_array($domen_to_EXTRACT, $domens_Arr)) { // Если такого домена в списке нет, значит, он отсутствует в списке доменов и зашифрованный ключ для него еще не сохранялся
        die('Домен ' . $domen_to_EXTRACT . ' в списке файлов еще не был сохранен, зашифрованный ключ для него также сохранен не был. Для сохранения вначале следует получить обычный, НЕзашифрованный ключ с сайта, соответствующего домену, вставить его в поле для секретного кода и потом сохранить.');
    }

    $sekret_code = $domens_secrets_Ass_Arr[$domen_to_EXTRACT];

    echo 'Зашифрованный ключ для домена <b>' . $domen_to_EXTRACT . '</b> успешно извлечен.' . '<script>//EXTRACT_OK;' . $domen_to_EXTRACT . ';' . $sekret_code . '</script>';
}


die();

/********   ФУНКЦИИ   ********/

function domens_SAVE($filename, $str){
    if (!file_exists($filename)) {
        return 'Файл ' . FIND_DOMEN_SAVEDDOMENS . ', где сохраняются доменные имена, не найден.';
    }

    if (@file_put_contents($filename . '_tmp', $str) === false) {
        return 'Операция не удалась.<br/>';
    }

    if (!@copy($filename . '_tmp', $filename)) {
        return 'Не удалось скопировать временный файл.<br/>';
    } else {
        if (!@unlink($filename . '_tmp')) {
            return 'Ошибка: временный файл ' . FIND_DOMEN_SAVEDDOMENS . '_tmp' . ' почему-то не был удален.';
        }
    }

// Если дошли досюда, значит, ошибок не было
    return 0;
}
