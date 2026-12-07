@php
    $pickerCalendar = ['solar_hijri' => 'jalali', 'gregorian' => 'gregorian', 'lunar_hijri' => 'hijri'][$calendarType] ?? 'gregorian';
@endphp
<div data-multi-calendar-datepicker
     data-name="{{ $name }}"
     data-value="{{ old($name, $displayValue) }}"
     data-canonical-value="{{ $gregorianValue ?? '' }}"
     data-calendar="{{ $pickerCalendar }}"
     aria-label="{{ $label }}"></div>
