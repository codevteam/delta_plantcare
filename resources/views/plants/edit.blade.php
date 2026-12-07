@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-2xl"><a class="text-sm text-emerald-700" href="{{ route('plants.show', $plant) }}">← بازگشت به جزئیات</a><h1 class="mt-3 text-3xl font-bold">ویرایش {{ $plant->name }}</h1>@include('plants.form', ['action' => route('plants.update', $plant), 'button' => 'ذخیره تغییرات', 'plant' => $plant, 'fertilizers' => $fertilizers])</div>
@endsection
