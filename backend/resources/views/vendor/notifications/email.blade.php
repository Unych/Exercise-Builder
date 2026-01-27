@component('mail::message')
# {{ $greeting ?? 'Здравствуйте!' }}

@foreach ($introLines as $line)
{{ $line }}
@endforeach

@isset($actionText)
<?php
    $color = match ($level) {
        'success', 'error' => $level,
        default => 'primary',
    };
?>
@component('mail::button', ['url' => $actionUrl, 'color' => $color])
{{ $actionText }}
@endcomponent
@endisset

@foreach ($outroLines as $line)
{{ $line }}
@endforeach

@isset($salutation)
{{ $salutation }}
@else
С уважением,<br>
Администрация Школьного Портала
@endisset

@isset($actionText)
@slot('subcopy')
@lang(
    "Если у вас возникли проблемы с нажатием кнопки \":actionText\", скопируйте и вставьте URL ниже\n".
    'в ваш веб-браузер:',
    [
        'actionText' => $actionText,
    ]
) <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
@endslot
@endisset
@endcomponent 