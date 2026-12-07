@php
    $pickerCalendar = ['solar_hijri' => 'jalali', 'gregorian' => 'gregorian', 'lunar_hijri' => 'hijri'][$calendarType] ?? 'gregorian';
@endphp
<div data-multi-calendar-datepicker
     data-range="true"
     data-start-name="start_date"
     data-end-name="end_date"
     data-start-value="{{ old('start_date', $startDateDisplay) }}"
     data-end-value="{{ old('end_date', $endDateDisplay) }}"
     data-start-canonical-value="{{ old('start_date', $startDate) }}"
     data-end-canonical-value="{{ old('end_date', $endDate) }}"
     data-calendar="{{ $pickerCalendar }}"
     aria-label="{{ __('بازهٔ تاریخ برنامه') }}"></div>
