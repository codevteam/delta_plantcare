@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-2xl"><a class="text-sm text-emerald-700" href="{{ route('fertilizers.index') }}">← بازگشت به کودها</a><h1 class="mt-3 text-3xl font-bold">ویرایش {{ $fertilizer->name }}</h1>@include('fertilizers.form', ['action' => route('fertilizers.update', $fertilizer), 'button' => 'ذخیره تغییرات', 'fertilizer' => $fertilizer])</div>
@endsection
