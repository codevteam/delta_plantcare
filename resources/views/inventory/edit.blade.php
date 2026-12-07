@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-3xl"><a href="{{ route('inventory.index') }}" class="text-sm text-emerald-700">← {{ __('بازگشت به انباری') }}</a><h1 class="mt-3 text-3xl font-bold text-emerald-800">{{ __('ویرایش آیتم انباری') }}</h1>@include('inventory.form', ['action' => route('inventory.update', $item), 'button' => __('ذخیره تغییرات'), 'item' => $item, 'category' => $item->category])</div>
@endsection
