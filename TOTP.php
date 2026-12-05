<?php
/* ВАЖНО! На компьютере, на котором будет запускаться генерация 6-значных цифровых TOTP-кодов для двухфакторной авторизации на том или ином сайте (домене), требуется
 * СИНХРОНИЗАЦИЯ времени с точностью до минуты. Например, с сервером time.windows.com (в Windows 7), т.п.; или с целевым сайтом. Иначе коды будут НЕВЕРНЫМИ.
 */


header('Content-Type: text/html; charset=utf-8');

/****  Первоначально обнуляем опасные переменные:  ****/
$iterations = 0;
$use_parol = 1;

require_once 'configuration.php';



if (!file_exists(FIND_DOMEN_SAVEDDOMENS)) {
    die('В текущем каталоге локального сервера отсутствует файл со списком сохраненных доменов (пусть хотя бы пустой).' . FIND_DOMEN_SAVEDDOMENS);

} else {
    $items_Arr = read_domens(FIND_DOMEN_SAVEDDOMENS);
    $domens_to_CHOOSE = implode('', $items_Arr[0]); // Потом будем выводить список ранее сохраненных доменов на экран
}


// ****************    ФУНКЦИИ   PHP    ***********************************************

// Функция читает домены и секр. коды, сохраненные в файле. Для этих доменов ранее сохранялись секретные коды и генерировались 6-значные цифровые коды двухфакторной авторизации
function read_domens($find_domen_savedDomens){
    $items_Arr = file($find_domen_savedDomens);
    $items_Arr = array_filter($items_Arr, function ($value) {

        return !preg_match('/^[\s\n\r]+$/', $value);
    });

    $item0 = $items_Arr[0];

    $path = "/LOCAL_only/REDACTOR/" . 'img/delete-40.png';
    $items_Arr = array_map(function ($value) use ($path) {
        $value_Arr = explode(';', trim($value));

        return '<div class="s2" data-shifr_key="' . $value_Arr[1] . '">' . trim($value_Arr[0]) . '<input class="butt-delete" src="' . $path . '" alt="&times;" title="Удалить домен из сохраненного списка" type="image"/></div>' . PHP_EOL;
    }, $items_Arr);

    return array($items_Arr, $item0);
}


?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>TOTP-генератор кодов для двухфакторной авторизации</title>
    <link href="/LOCAL_only/REDACTOR/redactor.css" media="all" rel="stylesheet" type="text/css"/>

    <style>
        body {
            font-family: sans-serif;
            margin: 20px;
        }

        .code {
            font-size: 28px;
            font-weight: bold;
            letter-spacing: 4px;
        }

        .ok {
            color: green;
        }

        .fail {
            color: red;
        }

        pre {
            background: #f4f4f4;
            padding: 8px;
        }

        #secret {
            vertical-align: middle;
        }

        p {
            margin: 0
        }

        .rezults tr {
            padding: 0;
            margin: 0
        }

        .rezults td {
            padding: 0 3px;
            border: solid 1px
        }

        * {
            font-size: 14px;
            -webkit-box-sizing: border-box;
            -moz-box-sizing: border-box;
            box-sizing: border-box;
        }

        .s2 {
            width: auto;
            height: 20px;
            border: solid 1px;
            background-color: white;
            display: none;
        }

        div.s2:hover {
            background-color: darkblue;
            color: white;
            height: 20px;
        }

        .s1 {
            min-width: 300px;
            height: 20px;
            border: solid 1px;
            background-color: white;
        }

        .s1:hover {
            background-color: darkblue;
            color: white;
        }

        .butt-delete {
            float: right;
            height: 100%;
            background: none repeat scroll 0% 0% #CBCBCB;
        }

        .butt-delete:hover {
            background-color: #CEB867;
        }

        .parol[data-p-about-parol] {
            max-width: 200px;
            display: inline-block;
            font-size: 80%;
            vertical-align: middle;
        }

        #parol.parol {
            display: inline-block;
            vertical-align: middle;
            width: 145px;
        }

        .no-parol[data-p-about-parol] {
            max-width: 200px;
            display: none;
            font-size: 80%;
            vertical-align: middle;
        }

        #parol.no-parol {
            display: inline-block;
            vertical-align: middle;
            width: 100%;
        }

        input.tmp_shadow {
            box-shadow: 0 0 6px 10px rgb(113, 255, 110);
        }
    </style>
</head>
<body>
<h1>TOTP-генератор 6-значных кодов (для двухфакторной авторизации)</h1>

<div id="tmpID">
    <div style="max-width: 50%; display: inline-block">
        <a href="https://localtotp.com/" style="display: block; margin-bottom: 15px;" target="_blank"
           title="Вебсервис проверки расчета кодов TOTP (не работает в Firefox 24, 36)">localtotp.com</a>

        <p style="display: inline-block; background-color: wheat; padding: 5px; border: solid 2px; margin-bottom: 10px">
            Секрет (Base32):<br>
            <input id="secret" size="50" oninput="input_animation(this)" type="text"
                   placeholder="Введите секретный код для домена..."
                   title="Вставьте секретный код, сообщенный сайтом для двухфакторной авторизации, типа GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ"
                   value="">
            <input id="extract" src="/LOCAL_only/REDACTOR/img/extract.png"
                   style="background-image: none; vertical-align: middle; height: 35px; display: inline-block; margin-left: 15px; margin-top: 0;"
                   onclick="save_extract_DOMEN('EXTRACT');" class="buttons_REDACTOR"
                   title="Извлечь зашифрованный секретный ключ для заданного домена/URL, расшифровать его и поместить в поле слева "
                   alt="Извлечь ключ для домена/URL" type="image">
        </p>


        <p>Текущий код: <span id="code" class="code">------</span><span id="left"></span></p>

        <p>
            <button id="refresh" title="Обновить сразу, чтобы не ждать время таймаута (1 сек.)">Обновить</button>
        </p>

        <h3>Проверка по тестовым векторам RFC 6238</h3>
        <p>Секрет: <code>12345678901234567890</code> (Base32: <code>GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ</code>)</p>
        <button id="rfc">Запустить тест RFC</button>
        <pre id="rfcResult"></pre>
    </div>

    <div style="display: inline-block; max-width: 50%; vertical-align: top; background-color: #FFC27C; border: solid 2px;">
        <div style="padding: 3px; background-color: #B9B38C;"><p data-p-about-parol=""
                                                                 class="<?php echo $use_parol ? 'parol' : 'no-parol'; ?>">
                Введите пароль для сохранения/обновления шифрованных секретных ключей на сервере:</p><input
                    class="<?php echo $use_parol ? 'parol' : 'no-parol'; ?>" type="text"
                    id="parol" <?php echo $use_parol ? '' : 'disabled="disabled"' ?>
                    title="<?php echo $use_parol ? 'Чтобы НЕ использовать пароль, установите переменную $use_parol = false' : 'Чтобы использовать пароль, установите переменную $use_parol = true';
                    echo PHP_EOL . ' (См. файл configuration.php)'; ?>"
                    placeholder="<?php echo $use_parol ? 'Введите пароль...' : '--- Пароль вводить не нужно, он не используется ---'; ?>" <?php echo $use_parol ? '' : 'autocomplete="off"'; ?>>
        </div>

        <div style="height: 35px; position: relative; min-width: 300px; margin: 7px 0 10px 0; display: inline-block;">
            <div id="s1all__"
                 title="Выбрать домен в интернете, для которого нужно создать 6-значные коды двухфакторной авторизации"
                 style="display: inline-block;  background-color: white; border: solid 2px green; position: absolute;"
                 onmouseleave="close_('s2')">
                <div id="s1" class="s1" onclick="open_close('s2'); return(false)" onmouseover="open_('s2')"
                     title="Ввести имя домена вручную" contenteditable="true"></div>

                <?php echo $domens_to_CHOOSE; ?>

            </div>

        </div>

        <input id="Save" src="/LOCAL_only/REDACTOR/img/save_as2.png"
               style="background-image: none; vertical-align: top; height: 35px; display: inline-block; margin-left: 15px; margin-top: 0;"
               onclick="save_extract_DOMEN('SAVE');" class="buttons_REDACTOR"
               title="Сохранить этот домен вместе с введенным для него секретным кодом " alt="Сохранить домен/URL"
               type="image">
        <!--  Блок для показа ответов сервера -->
        <div id="tmpID_response"></div>

    </div>
</div>


<script>

    // Функция запускает временную "анимацию" (подсветку) тега <input> при изменении его содержимого
    function input_animation($this) {
        $this.classList.add('tmp_shadow');

        setTimeout(function () {
            $this.classList.remove('tmp_shadow');
        }, 1500);
    }

    /* Функция сохраняет введенный пользователем домен в списке доменов на жестком диске (в файле find-domen-savedDomens.txt)
     Или извлекаем зашифрованный секретный ключ из списка доменов для заданного домена */
    function save_extract_DOMEN(to_do) {
        var parent_Node = document.getElementById('s1all__');
        var node = document.getElementById('s1');
        var mess = node.textContent;

        var use_parol = '<?php echo $use_parol; ?>';

        var parol = (use_parol == 'true') ? document.getElementById('parol').value : ''; // Если задан параметр "без пароля", то будет применяться пустой пароль
        if (!parol && use_parol == 'true') {
            alert('Введите пароль!');
            return;
        }

        var message, SALT, sekret_code_shifr, body, request;

        if (to_do === 'SAVE') { // Сохранение домена и сохранение /обновление шифрованного ключа для него
            message = 'Введите URL (или только сам домен), секретный ключ для которого требуется сохранить на жестком диске в зашифрованном виде. Для этого URL/домена будут создаваться 6-значные коды двухфакторной авторизации. Допустимы цифры, латинские буквы, а также . - _ : /';
        }
        if (to_do === "EXTRACT") { // Извлечение шифрованного ключа для домена
            message = 'Введите URL (или только сам домен), для которого требуется получить сохраненный ранее зашифрованный секретный ключ и расшифровать его. На основе  ключа для этого URL/домена будут создаваться 6-значные коды двухфакторной авторизации. Допустимы цифры, латинские буквы, а также . - _ : /'
        }

        if (!/^[\da-z\._:/-]+$/i.test(mess)) {
            alert(message);
            return;
        } else {
            mess = encodeURIComponent(mess);
        }

        if (to_do === 'SAVE') {
            if (!confirm("Обновить секретный зашифрованный ключ для домена " + mess + ' ? Если обновить, то ранее сохраненный секретный ключ будет ПОТЕРЯН') == true) {
                return null;
            }

            var sekret_code = document.getElementById('secret').value;

            if (!sekret_code) {
                alert('Введите секретный код, сообщенный сторонним сайтом для его двухфакторной авторизации!');
                return;
            }
            var len = '<?php echo $secret_len; ?>';
            if (sekret_code.length > parseInt(len)) {
                alert('Секретный код слишком длинный. Допускается не более ' + len + ' символов.');
                return;
            }
            if (/[^A-Z2-7=]/.test(sekret_code)) {
                alert('Секретный код содержит недопустимые символы. Он может содержать только заглавные латинские буквы A, ..., Z, а также цифры от 2 до 7');
                return;
            }

            SALT = Math.random();   // уникальная соль для каждой записи
            sekret_code_shifr = createProtectedRecord(sekret_code, parol, SALT);

            body = 'domen_to_SAVE=' + mess + '&sekret_code=' + sekret_code_shifr + '&parol=' + parol;

            request = ['SAVING_OK', parent_Node, node];
        }
        if (to_do === "EXTRACT") {
            body = 'domen_secret_to_EXTRACT=' + mess + '&parol=' + parol;
            request = ['EXTRACT_OK', mess, parol];
        }

        var url_php = 'TOTP_DOMEN_saver.php?' + '&r=' + Math.random();
        send_REQUEST1(body, request, confirm_domenName_SAVING, url_php);
    }

    // Функция открывает или закрывает раскрывающийся список (редактируемый аналог select)
    function open_close(identif) {
// Раскрыть или закрыть раскрывающийся список, в зависимости от того, закрыт он или раскрыт
        document.getElementById('s1').style.backgroundColor = "white";
        document.getElementById('s1').style.color = "black";
        if ((document.getElementById('s1').textContent == "")) {
            for (var i = 0; i < document.getElementsByClassName(identif).length; i++) {
                if (document.getElementsByClassName(identif)[i].style.display == "none") {
                    document.getElementsByClassName(identif)[i].style.display = "block";
                } else {
                    document.getElementsByClassName(identif)[i].style.display = "none";
                }
            }
        }
    }


    function open_(identif) {// Раскрыть раскрывающийся список
        for (var i = 0; i < document.getElementsByClassName(identif).length; i++) {
            document.getElementsByClassName(identif)[i].style.display = "block";
        }
    }

    function close_(identif) {// Закрыть раскрывающийся список
        for (var i = 0; i < document.getElementsByClassName(identif).length; i++) {
            document.getElementsByClassName(identif)[i].style.display = "none";
        }
    }


    // Удаление домена из файла, сохраненного на сервере и затем из списка на странице
    document.getElementById('s1all__').onclick = function (e) {
        var item = e.target || e.srcElement;

        if (item.hasAttribute('id') && item.id === 's1') {
            return;
        }

        var item_tagName = item.tagName.toLowerCase();

        if (item_tagName === 'input') { // Если был сделан клик по картинке (с красным крестиком) .butt-delete

            var use_parol = '<?php echo $use_parol; ?>';

            var parol = (use_parol == 'true') ? document.getElementById('parol').value : ''; // Если задан параметр "без пароля", то будет применяться пустой пароль
            if (!parol && use_parol == 'true') {
                alert('Введите пароль!');
                return;
            }

            if (!confirm("Удалить домен " + item.parentNode.textContent + ' из списка доменов? При этом секретный ключ для двухфакторной авторизации на этот домен будет УДАЛЕН') == true) {
                return null;
            }

            var mess = item.parentNode.textContent;
            var request = ['DELETING_OK', item.parentNode];

            var url_php = 'TOTP_DOMEN_saver.php?' + '&r=' + Math.random(); // Удаляем домен из списка
            var body = 'domen_to_DELETE=' + mess + '&parol=' + parol;

            send_REQUEST1(body, request, confirm_domenName_DELETING, url_php);

            return;
        }

        // Вставка содержимого выбранного пункта раскрывающегося списка в верхний (первоначальный) пункт
        document.getElementById('s1').textContent = item.textContent;
    };


    function send_REQUEST1(body, request, Function_after1, url_php) { // Функция выполняет запрос на сервер

        var xhr = new XMLHttpRequest();

        xhr.open("POST", url_php, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

        xhr.onreadystatechange = function xhr_state() {
            if (xhr.readyState != 4) return;
            if (xhr.status == 200) {
                if (xhr.responseText != 1) {

                    // Принят ответ сервера
                    var responseTEXT = xhr.responseText;

                    if (responseTEXT !== "") {

                        if (request != '' && Function_after1 != '') { // Выполняем функцию с именем Function_after1 в зависимости от request и ответа сервера
//                        var func = new Function('return ' + Function_after1)();
//                    func.call(window.document, request, server_answer);
                            Function_after1(request, responseTEXT);
                        }

                    } else {
                        alert('Ошибка 1: ответ сервера - некорректный, пустой.' + ' в функции ' + arguments.callee.name);
                    }

                } else {
                    alert('xhr custom error 2:\nОшибка сервера\n' + xhr.statusText + ' в функции ' + arguments.callee.name);
                }
            } else {
                alert('xhr error 2\nВозможно, сервер недоступен\n' + xhr.statusText + '\n\n Проверьте, есть ли у Вас в данный момент связь с сервером, на котором находится эта программа.\n Если локальный сервер точно запущен - подождите пару минут, пока обновится кэш IP-адресов браузера. Или - обновите страницу.');
            }
        };

        xhr.send(body); // запрос
    }


    // Функция выполняет дальнейшие действия после ответа сервера на запрос по удалению домена и его секретного ключа из списка файлов
    function confirm_domenName_DELETING(request, server_answer) {

        if (!server_answer) {
            return;
        }

        if (server_answer !== 'NO_tmpID') {
            document.getElementById("tmpID_response").innerHTML = server_answer; // Записываем ответ в блок с id="tmpID_response"
        }

// Предполагается, что в ответе сервера м.б. НЕ БОЛЕЕ 1 пары тегов <script>
        var server_answer_script = server_answer.replace(/^([\s\S]*)<script>/, '').replace(/<\/script>[\s\S]*$/, ''); // Берем контент между тегами <script>

        var server_answer_Arr = server_answer_script.split(';');

        if (server_answer_Arr[0].substr(2) === request[0]) {
            var item = request[1]; // Пункт из всплывающего списка, который нужно удалить

            if (item.textContent === server_answer_Arr[1]) { // На всякий случай, убеждаемся, что сервер подтвердил удаление именно этого домена из списка доменов
                try { // Т.к. сервер подтвердил удаление этого домена из списка доменов, то стоит его удалить и на самой странице из всп. списка (чтобы не обновлять ее)
                    item.onclick = null; // на всякий случай
                    item.parentNode.removeChild(item);
                } catch (er) {
                    alert('Ошибка: ' + request[0]);
                    console.log(er);
                }
            } else {
                alert('Ошибка: делалась попытка удалить домен ' + item.textContent + ' из списка доменов, но сервер почему-то удалил другой домен - ' + server_answer_Arr[1].substr(2));
            }

        }
    }

    // Функция выполняет дальнейшие действия после ответа сервера на запрос по сохранению/обновлению домена и его секретного ключа в списке файлов
    function confirm_domenName_SAVING(request, server_answer) {

        if (!server_answer) {
            return;
        }

        if (server_answer !== 'NO_tmpID') {
            document.getElementById("tmpID_response").innerHTML = server_answer; // Записываем ответ в блок с id="tmpID_response"
        }

        // Предполагается, что в ответе сервера м.б. НЕ БОЛЕЕ 1 пары тегов <script>
        var server_answer_script = server_answer.replace(/^([\s\S]*)<script>/, '').replace(/<\/script>[\s\S]*$/, ''); // Берем контент между тегами <script>

        var server_answer_Arr = server_answer_script.split(';');


        if (server_answer_Arr[0].substr(2) === request[0]) { // Раз уж сервер подтвердил операцию (например, добавление домена (или обновление секр. ключа) в список доменов)

// 1. Для операции "сохранить/обновить домен и его зашифрованный секретный ключ"
            if (request[0] === 'SAVING_OK') { // Нужно этот домен добавить и на самой странице (чтобы не обновлять ее)
// Вначале надо найти все теги с таким доменом в списке доменов на странице и, если они есть, удалить их
                var tags = document.getElementsByClassName('s2');
                for (var i = tags.length - 1; i >= 0; i--) {
                    if (tags[i].textContent === server_answer_Arr[1]) {
                        tags[i].parentNode.removeChild(tags[i]);
                    }
                }

                try {
                    var parent_Node = request[1];
                    var node_before = request[2].nextElementSibling;

                    var elem = document.createElement('div');
                    elem.setAttribute('class', 's2');
                    elem.style.display = 'block';

                    if (node_before) {
                        var clone = node_before.cloneNode(true);
                        clone = clone.getElementsByTagName('input')[0];

                        elem.textContent = server_answer_Arr[1]; // Имя домена, присланное сервером (для подтверждения операции) после вставки в файл со списком
                        elem.setAttribute('data-shifr_key', server_answer_Arr[2]);
                        elem.appendChild(clone);

                        parent_Node.insertBefore(elem, node_before);

                    } else {
                        parent_Node.appendChild(elem);
                        alert('Чтобы увидеть сохраненный домен в списке, обновите страницу.');
                    }

                } catch (er) {
                    alert('Ошибка: ' + request[0]);
                    console.log(er);
                }
            }
// 2. Для операции "извлечь зашифр. секретный ключ из списка файлов"
            if (request[0] === 'EXTRACT_OK') {
                if (server_answer_Arr[1] !== request[1]) { // Проверяем на всякий случай
                    alert('Ошибка: был выбран домен ' + request[1] + ', однако сервер вернул подтверждение почему-то для домена ' + server_answer_Arr[1]);
                    return;
                }

                var parol = request[2];
                var secret_code = recoverKey(server_answer_Arr[2], parol);
                var mess;

                if (secret_code === null) { // Значит, не совпал пароль, который использовался ранее, при шифровании секретного кода для данного домена
                    mess = 'Похоже, при шифровании сохраненного ранее секретного кода был использован ДРУГОЙ пароль, не совпадающий с введенными вами паролем.\nЧтобы получить расшифрованный секретный код, нужно ввести тот пароль, который использовался ранее.';
                } else {
                    mess = "Вот секретный код, ранее переданный сайтом " + request[1] + ", сохраненный в списке доменов и теперь - извлеченный:\n\n" + secret_code + "\n\nОн будет вставлен в поле для секретного кода и для него начнут вычисляться 6-значные коды двухфакторной авторизации TOTP";
                }

                alert(mess);

                var input = document.getElementById('secret');
                input.value = secret_code;
                input.dispatchEvent(new Event('input', {bubbles: true})); // Иначе событие input не сработает, т.к. текст вставлен средствами JS, а не пользователем
            }

        }
    }

    /************   КРИПТОГРАФИЯ    **************/

    /* ============================================================
     1. SHA-1 (ручная реализация, только для строк/байтов)
     ============================================================ */
    function sha1Bytes(bytes) {
        // bytes: массив чисел 0..255
        var ml = bytes.length * 8;               // длина в битах
        // Дополнение: 0x80, затем нули до 56 mod 64, затем 8 байт длины
        var withPad = bytes.slice(0);
        withPad.push(0x80);
        while (withPad.length % 64 !== 56) withPad.push(0x00);
        // 8 байт длины (big-endian). Для наших задач длина < 2^32, старшие 4 байта = 0
        var hi = Math.floor(ml / 4294967296);
        var lo = ml >>> 0;
        withPad.push((hi >>> 24) & 0xff, (hi >>> 16) & 0xff, (hi >>> 8) & 0xff, hi & 0xff);
        withPad.push((lo >>> 24) & 0xff, (lo >>> 16) & 0xff, (lo >>> 8) & 0xff, lo & 0xff);

        var h0 = 0x67452301, h1 = 0xEFCDAB89, h2 = 0x98BADCFE,
            h3 = 0x10325476, h4 = 0xC3D2E1F0;

        for (var i = 0; i < withPad.length; i += 64) {
            var w = new Array(80);
            for (var j = 0; j < 16; j++) {
                w[j] = ((withPad[i + j * 4] << 24) |
                    (withPad[i + j * 4 + 1] << 16) |
                    (withPad[i + j * 4 + 2] << 8) |
                    (withPad[i + j * 4 + 3])) >>> 0;
            }
            for (j = 16; j < 80; j++) {
                var x = w[j - 3] ^ w[j - 8] ^ w[j - 14] ^ w[j - 16];
                w[j] = ((x << 1) | (x >>> 31)) >>> 0;
            }
            var a = h0, b = h1, c = h2, d = h3, e = h4;
            for (j = 0; j < 80; j++) {
                var f, k;
                if (j < 20) {
                    f = (b & c) | ((~b) & d);
                    k = 0x5A827999;
                } else if (j < 40) {
                    f = b ^ c ^ d;
                    k = 0x6ED9EBA1;
                } else if (j < 60) {
                    f = (b & c) | (b & d) | (c & d);
                    k = 0x8F1BBCDC;
                } else {
                    f = b ^ c ^ d;
                    k = 0xCA62C1D6;
                }
                var temp = (((a << 5) | (a >>> 27)) + f + e + k + w[j]) >>> 0;
                e = d;
                d = c;
                c = ((b << 30) | (b >>> 2)) >>> 0;
                b = a;
                a = temp;
            }
            h0 = (h0 + a) >>> 0;
            h1 = (h1 + b) >>> 0;
            h2 = (h2 + c) >>> 0;
            h3 = (h3 + d) >>> 0;
            h4 = (h4 + e) >>> 0;
        }

        var out = [];
        [h0, h1, h2, h3, h4].forEach(function (h) {
            out.push((h >>> 24) & 0xff, (h >>> 16) & 0xff, (h >>> 8) & 0xff, h & 0xff);
        });
        return out; // 20 байт
    }

    /* ============================================================
     2. HMAC-SHA1
     ============================================================ */
    function hmacSha1(keyBytes, msgBytes) {
        var blockSize = 64;
        var key = keyBytes.slice(0);
        if (key.length > blockSize) key = sha1Bytes(key);
        while (key.length < blockSize) key.push(0x00);

        var ipad = [], opad = [];
        for (var i = 0; i < blockSize; i++) {
            ipad.push(key[i] ^ 0x36);
            opad.push(key[i] ^ 0x5c);
        }
        var inner = sha1Bytes(ipad.concat(msgBytes));
        return sha1Bytes(opad.concat(inner));
    }

    /* ============================================================
     3. Base32 decode (RFC 4648, без padding)
     ============================================================ */
    function base32Decode(str) {
        var alphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZ234567";
        str = str.replace(/=+$/g, "").toUpperCase().replace(/\s+/g, "");
        var bits = 0, value = 0, out = [];
        for (var i = 0; i < str.length; i++) {
            var idx = alphabet.indexOf(str.charAt(i));
            if (idx < 0) throw new Error("Недопустимый символ Base32: " + str.charAt(i));
            value = (value << 5) | idx;
            bits += 5;
            if (bits >= 8) {
                bits -= 8;
                out.push((value >>> bits) & 0xff);
            }
        }
        return out;
    }

    /* ============================================================
     4. TOTP (RFC 6238) на 6 цифр, шаг 30 с, HMAC-SHA1
     ============================================================ */
    function totp(secretBase32, unixSeconds, digits) {
        digits = digits || 6;
        var key = base32Decode(secretBase32);
        var counter = Math.floor(unixSeconds / 30);
        // 8-байтовый счётчик big-endian без BigInt
        var msg = [
            (counter / 4294967296) >>> 0, counter >>> 0
        ];
        var msgBytes = [
            (msg[0] >>> 24) & 0xff, (msg[0] >>> 16) & 0xff, (msg[0] >>> 8) & 0xff, msg[0] & 0xff,
            (msg[1] >>> 24) & 0xff, (msg[1] >>> 16) & 0xff, (msg[1] >>> 8) & 0xff, msg[1] & 0xff
        ];
        var hmac = hmacSha1(key, msgBytes);

        // dynamic truncation
        var offset = hmac[hmac.length - 1] & 0x0f;
        var bin = ((hmac[offset] & 0x7f) << 24) |
            ((hmac[offset + 1] & 0xff) << 16) |
            ((hmac[offset + 2] & 0xff) << 8) |
            (hmac[offset + 3] & 0xff);
        bin = bin >>> 0;

        var mod = Math.pow(10, digits);
        var code = (bin % mod).toString();
        while (code.length < digits) code = "0" + code;
        return code;
    }

    /* ============================================================
     5. Интерфейс страницы
     ============================================================ */
    function $(id) {
        return document.getElementById(id);
    }

    function updateCode() {
        try {
            var secret = $("secret").value.trim();
            var now = Math.floor(new Date().getTime() / 1000);
            var code = totp(secret, now, 6);

            if ($("code").innerHTML !== code) {
                $("code").innerHTML = code;
                $("code").className = "code";
            }
            var left = 30 - (now % 30);
            $("left").innerHTML = "(осталось " + left + " с)";

        } catch (er) {
            $("code").innerHTML = "Ошибка";
            $("left").innerHTML = er.message;
            $("code").className = "code fail";
        }
    }

    $("refresh").onclick = updateCode;

    $("rfc").onclick = function () {
        // Официальные тестовые векторы RFC 6238 (8 цифр, ключ 12345678901234567890)
        var secret = "GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ";
        var vectors = [
            [59, "94287082"],
            [1111111109, "07081804"],
            [1111111111, "14050471"],
            [1234567890, "89005924"],
            [2000000000, "69279037"],
            [20000000000, "65353130"]
        ];
        var lines = [];
        var allOk = true;
        for (var i = 0; i < vectors.length; i++) {
            var t = vectors[i][0], expected8 = vectors[i][1];
            var got8 = totp(secret, t, 8);
            var ok = (got8 === expected8);
            if (!ok) allOk = false;
            lines.push("t=" + t + "  ожидалось " + expected8 + "  получено " + got8 + "  " + (ok ? "OK" : "FAIL"));
        }
        $("rfcResult").innerHTML = lines.join("\n") + "\n\n" +
            (allOk ? "Все тесты пройдены." : "Есть расхождения!");
    };

    // Первичная отрисовка и автообновление раз в секунду
    updateCode();
    setInterval(updateCode, 1000);
</script>


<script type="">
    /* <!-- [CDATA [*/

    /* =====================================================================
     Хранение заранее заданной строки-ключа под паролем.
     Пароль -> PBKDF2 -> гамма -> XOR с строкой -> запись "enc$соль$шифртекст".
     Без правильного пароля строка из записи не извлекается.
     Чистый ES5, Firefox 24+.
     ===================================================================== */

    /* ---------- Параметры ---------- */

    var ITERATIONS = '<?php echo $iterations; ?>';   // стоимость перебора; замерить на целевом железе

    /* ---------- Строка -> массив байтов (UTF-8) ---------- */

    function utf8Bytes(str) {
        var out = [], i, c, c2;
        for (i = 0; i < str.length; i++) {
            c = str.charCodeAt(i);
            if (c < 0x80) {
                out.push(c);
            }
            else if (c < 0x800) {
                out.push(0xC0 | (c >> 6), 0x80 | (c & 63));
            } else if (c >= 0xD800 && c <= 0xDBFF && i + 1 < str.length) {
                c2 = str.charCodeAt(++i);
                c = 0x10000 + ((c & 0x3FF) << 10) + (c2 & 0x3FF);
                out.push(0xF0 | (c >> 18), 0x80 | ((c >> 12) & 63),
                    0x80 | ((c >> 6) & 63), 0x80 | (c & 63));
            } else {
                out.push(0xE0 | (c >> 12), 0x80 | ((c >> 6) & 63), 0x80 | (c & 63));
            }
        }
        return out;
    }

    /* ---------- SHA-256: массив байтов -> 32 байта ---------- */

    function sha256(msg) {
        var K = [
            0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
            0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
            0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
            0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
            0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
            0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
            0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
            0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2
        ];
        var H = [0x6a09e667, 0xbb67ae85, 0x3c6ef372, 0xa54ff53a,
            0x510e527f, 0x9b05688c, 0x1f83d9ab, 0x5be0cd19];
        var l = msg.length, data = msg.concat([0x80]), i, j;
        while (data.length % 64 !== 56) {
            data.push(0);
        }
        var bits = l * 8,
            hi = Math.floor(bits / 4294967296),
            lo = bits - hi * 4294967296;
        data.push((hi >>> 24) & 255, (hi >>> 16) & 255, (hi >>> 8) & 255, hi & 255,
            (lo >>> 24) & 255, (lo >>> 16) & 255, (lo >>> 8) & 255, lo & 255);

        function rotr(x, n) {
            return ((x >>> n) | (x << (32 - n))) >>> 0;
        }

        for (i = 0; i < data.length; i += 64) {
            var w = new Array(64);
            for (j = 0; j < 16; j++) {
                w[j] = ((data[i + 4 * j] << 24) | (data[i + 4 * j + 1] << 16) |
                    (data[i + 4 * j + 2] << 8) | data[i + 4 * j + 3]) >>> 0;
            }
            for (j = 16; j < 64; j++) {
                var s0 = (rotr(w[j - 15], 7) ^ rotr(w[j - 15], 18) ^ (w[j - 15] >>> 3)) >>> 0,
                    s1 = (rotr(w[j - 2], 17) ^ rotr(w[j - 2], 19) ^ (w[j - 2] >>> 10)) >>> 0;
                w[j] = (w[j - 16] + s0 + w[j - 7] + s1) >>> 0;
            }
            var a = H[0], b = H[1], c = H[2], d = H[3],
                e = H[4], f = H[5], g = H[6], h = H[7];
            for (j = 0; j < 64; j++) {
                var S1 = (rotr(e, 6) ^ rotr(e, 11) ^ rotr(e, 25)) >>> 0,
                    ch = ((e & f) ^ (~e & g)) >>> 0,
                    t1 = (h + S1 + ch + K[j] + w[j]) >>> 0,
                    S0 = (rotr(a, 2) ^ rotr(a, 13) ^ rotr(a, 22)) >>> 0,
                    maj = ((a & b) ^ (a & c) ^ (b & c)) >>> 0,
                    t2 = (S0 + maj) >>> 0;
                h = g;
                g = f;
                f = e;
                e = (d + t1) >>> 0;
                d = c;
                c = b;
                b = a;
                a = (t1 + t2) >>> 0;
            }
            H[0] = (H[0] + a) >>> 0;
            H[1] = (H[1] + b) >>> 0;
            H[2] = (H[2] + c) >>> 0;
            H[3] = (H[3] + d) >>> 0;
            H[4] = (H[4] + e) >>> 0;
            H[5] = (H[5] + f) >>> 0;
            H[6] = (H[6] + g) >>> 0;
            H[7] = (H[7] + h) >>> 0;
        }
        var out = [];
        for (i = 0; i < 8; i++) {
            out.push((H[i] >>> 24) & 255, (H[i] >>> 16) & 255,
                (H[i] >>> 8) & 255, H[i] & 255);
        }
        return out;
    }

    /* ---------- HMAC-SHA256 ---------- */

    function hmacSha256(key, msg) {
        if (key.length > 64) {
            key = sha256(key);
        }
        var ipad = [], opad = [], i, b;
        for (i = 0; i < 64; i++) {
            b = (i < key.length) ? key[i] : 0;
            ipad.push(b ^ 0x36);
            opad.push(b ^ 0x5C);
        }
        return sha256(opad.concat(sha256(ipad.concat(msg))));
    }

    /* ---------- PBKDF2-HMAC-SHA256 ---------- */

    function pbkdf2(passwordBytes, saltBytes, iterations, dkLen) {
        var blocks = Math.ceil(dkLen / 32), out = [], bi, j, k;
        for (bi = 1; bi <= blocks; bi++) {
            var u = hmacSha256(passwordBytes,
                saltBytes.concat([(bi >>> 24) & 255, (bi >>> 16) & 255,
                    (bi >>> 8) & 255, bi & 255]));
            var t = u.slice(0);
            for (j = 1; j < iterations; j++) {
                u = hmacSha256(passwordBytes, u);
                for (k = 0; k < 32; k++) {
                    t[k] ^= u[k];
                }
            }
            out = out.concat(t);
        }
        return out.slice(0, dkLen);
    }

    /* ---------- base64url туда и обратно ---------- */

    function bytesToBase64url(bytes) {
        var bin = '', i;
        for (i = 0; i < bytes.length; i++) {
            bin += String.fromCharCode(bytes[i]);
        }
        return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }

    function bytesFromBase64url(str) {
        var s = str.replace(/-/g, '+').replace(/_/g, '/');
        while (s.length % 4) {
            s += '=';
        }
        var bin = atob(s), out = [], i;
        for (i = 0; i < bin.length; i++) {
            out.push(bin.charCodeAt(i));
        }
        return out;
    }

    /* =====================================================================
     Основной уровень: защита фиксированной строки паролем
     ===================================================================== */

    /* Гамма (keystream): PBKDF2 -> ключ шифрования, затем SHA-256 с счётчиком */
    function keyStream(passwordBytes, saltStr, length) {
        var key = pbkdf2(passwordBytes, utf8Bytes(saltStr + ':enc'), ITERATIONS, 32);
        var out = [], blocks = Math.ceil(length / 32), b, j, blk, n;
        for (b = 0; b < blocks; b++) {
            n = b * 4;
            blk = sha256(key.concat([b & 255, (b >> 8) & 255,
                (b >> 16) & 255, (b >> 24) & 255]));
            for (j = 0; j < 32 && out.length < length; j++) {
                out.push(blk[j]);
            }
        }
        return out;
    }

    /* Создание записи: фиксированная строка под паролем */
    function createProtectedRecord(fixedKey, password, saltStr) {
        var pt = utf8Bytes(fixedKey);
        var ks = keyStream(utf8Bytes(password), saltStr, pt.length);
        var ct = [], i;
        for (i = 0; i < pt.length; i++) {
            ct.push(pt[i] ^ ks[i]);
        }
        return 'enc$' + saltStr + '$' + bytesToBase64url(ct);
    }

    /* Извлечение строки из записи по паролю; неверный пароль -> null */
    function recoverKey(record, password) {
        var parts = record.split('$');
        if (parts.length !== 3 || parts[0] !== 'enc') {
            return null;
        }
        var salt = parts[1], ct = bytesFromBase64url(parts[2]);
        var ks = keyStream(utf8Bytes(password), salt, ct.length);
        var out = '', i, c;
        for (i = 0; i < ct.length; i++) {
            c = ct[i] ^ ks[i];
            if (c < 32 || c > 126) {
                return null;
            }   // мусор => пароль неверен
            out += String.fromCharCode(c);
        }
        return out;
    }

    /* =====================================================================
     Самопроверка
     ===================================================================== */

    function toHex(bytes) {
        var s = '', i;
        for (i = 0; i < bytes.length; i++) {
            s += ('0' + bytes[i].toString(16)).slice(-2);
        }
        return s;
    }

    function selfTest() {
        /* Официальные тест-векторы PBKDF2-HMAC-SHA256 */
        var t1 = toHex(pbkdf2(utf8Bytes('password'), utf8Bytes('salt'), 1, 32));
        var t2 = toHex(pbkdf2(utf8Bytes('password'), utf8Bytes('salt'), 2, 32));
        var t3 = toHex(pbkdf2(utf8Bytes('password'), utf8Bytes('salt'), 4096, 32));
        var cryptoOk = t1 === '120fb6cffcf8b32c43e7225256c4f837a86548c92ccc35480805987cb70be17b'
            && t2 === 'ae4d0c95af6b46d32d0adff928f06dd02a303f8ef3c251dfd6e2d85a95474c43'
            && t3 === 'c5e478d59288c841aa530db6845c4c8d962893a0016846102744e8fc8d7d7b01';

        /* Круговой тест схемы: шифруем и расшифровываем */
        var rec = createProtectedRecord('ejkntvlkjbnQWR', 'пароль_пользователя', 'соль-записи');
        var roundOk = recoverKey(rec, 'пароль_пользователя') === 'ejkntvlkjbnQWR'
            && recoverKey(rec, 'неверный_пароль') === null;

        return cryptoOk && roundOk;
    }

    /* =====================================================================
     Пример использования
     =====================================================================*/

    // 1. Создание записи (один раз):
    var SALT = 'уникальная-соль-этой-записи';   // уникальна для каждой записи
    var record = createProtectedRecord('ejkntvlkjbnQWR', 'пароль_пользователя', SALT);
    // record -> 'enc$уникальная-соль-этой-записи$...'  — сохранить только её

    // 2. Извлечение ключа при вводе пароля:
    var key = recoverKey(record, 'пароль_пользователя');
    // key === 'ejkntvlkjbnQWR'  — строка, которая была зашита в запись

    var wrong = recoverKey(record, 'другой_пароль');
    // wrong === null — без правильного пароля строка не извлекается

    /*   ===================================================================== */


</script>


</body>
</html>