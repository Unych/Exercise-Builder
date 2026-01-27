<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Восстановление пароля</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #ffffff;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        .header {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid #eaeaea;
        }
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #3490dc;
        }
        .content {
            padding: 20px 0;
            line-height: 1.6;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            margin: 20px 0;
            background-color: #3490dc;
            color: #ffffff;
            text-decoration: none;
            border-radius: 4px;
            font-weight: 600;
        }
        .footer {
            padding: 20px 0;
            border-top: 1px solid #eaeaea;
            text-align: center;
            font-size: 12px;
            color: #888;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">Школьный Портал</div>
        </div>
        <div class="content">
            <h2>Здравствуйте!</h2>
            <p>Вы получили это письмо, потому что мы получили запрос на сброс пароля для вашей учетной записи в Школьном Портале.</p>
            <p>Для сброса пароля нажмите на кнопку ниже:</p>
            <div style="text-align: center;">
                <a href="{{ $url }}" class="button">Сбросить пароль</a>
            </div>
            <p>Срок действия ссылки для сброса пароля истекает через 60 минут.</p>
            <p>Если вы не запрашивали сброс пароля, никаких дальнейших действий не требуется.</p>
            <p>С уважением,<br>Администрация Школьного Портала</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Школьный Портал. Все права защищены.</p>
            <p>Это автоматическое сообщение, пожалуйста, не отвечайте на него.</p>
        </div>
    </div>
</body>
</html> 