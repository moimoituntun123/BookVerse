@extends('layouts.bookverse')

@section('title', 'Thông tin cá nhân - BookVerse')

@section('content')
<div class="container-site py-7 sm:py-10">
    <div class="mx-auto max-w-4xl overflow-hidden rounded-xl bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#f0edf1] px-5 py-5 sm:px-8">
            <div>
                <span class="section-eyebrow">TÀI KHOẢN BOOKVERSE</span>
                <h1 class="section-title mt-1">Quản lý thông tin cá nhân</h1>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="rounded-lg border border-[#e43b79] px-4 py-2 text-sm font-bold text-[#d92768] transition hover:bg-[#fff5f8]">Đăng xuất</button>
            </form>
        </div>

        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="grid gap-8 p-5 sm:p-8 lg:grid-cols-[220px_1fr]">
            @csrf
            @method('PUT')

            <div class="text-center">
                @if($user->avatar)
                    <img src="{{ asset('storage/' . $user->avatar) }}" alt="Avatar của {{ $user->name }}" class="mx-auto h-32 w-32 rounded-full object-cover ring-4 ring-[#fde7ef]">
                @else
                    <div class="mx-auto grid h-32 w-32 place-items-center rounded-full bg-[#fde7ef] text-[#d92768] ring-4 ring-[#fff5f8]">
                        <x-icon name="user" class="h-16 w-16" />
                    </div>
                @endif
                <label for="avatar" class="mt-4 block text-sm font-bold text-[#d92768]">Ảnh đại diện</label>
                <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-xs text-[#777482] file:mr-2 file:rounded-md file:border-0 file:bg-[#fde7ef] file:px-3 file:py-2 file:text-xs file:font-bold file:text-[#c82c64]">
                @error('avatar')
                    <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="mb-1.5 block text-sm font-semibold">Họ và tên</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="100" class="w-full rounded-lg border border-[#dedce4] px-3 py-2.5 text-sm outline-none focus:border-[#e43b79]">
                    @error('name')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="address" class="mb-1.5 block text-sm font-semibold">Địa chỉ</label>
                    <input id="address" name="address" type="text" value="{{ old('address', $user->address) }}" maxlength="255" class="w-full rounded-lg border border-[#dedce4] px-3 py-2.5 text-sm outline-none focus:border-[#e43b79]">
                    @error('address')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="phone_number" class="mb-1.5 block text-sm font-semibold">Số điện thoại</label>
                    <input id="phone_number" name="phone_number" type="tel" value="{{ old('phone_number', $user->phone_number) }}" maxlength="20" class="w-full rounded-lg border border-[#dedce4] px-3 py-2.5 text-sm outline-none focus:border-[#e43b79]">
                    @error('phone_number')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="date_of_birth" class="mb-1.5 block text-sm font-semibold">Ngày sinh</label>
                    <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth', optional($user->date_of_birth)->toDateString()) }}" max="{{ now()->toDateString() }}" class="w-full rounded-lg border border-[#dedce4] px-3 py-2.5 text-sm outline-none focus:border-[#e43b79]">
                    @error('date_of_birth')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="email" class="mb-1.5 block text-sm font-semibold">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="100" class="w-full rounded-lg border border-[#dedce4] px-3 py-2.5 text-sm outline-none focus:border-[#e43b79]">
                    @error('email')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="button-pink">Lưu thay đổi</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
