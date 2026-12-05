
@extends('admin.layouts.app')

@section('title', 'Admin Dashboard')
@section('page-title', 'Dashboard')

@section('content')

    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-800">
            Welcome to Admin Panel
        </h2>

        <p class="mt-1 text-gray-500">
            Manage your application from here.
        </p>
    </div>

    <!-- Dashboard Cards -->
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">

        <div class="p-6 bg-white shadow-sm rounded-xl">
            <p class="text-gray-500">Total Users</p>
            <h3 class="mt-3 text-3xl font-bold">-</h3>
        </div>

        <div class="p-6 bg-white shadow-sm rounded-xl">
            <p class="text-gray-500">Total Visitors</p>
            <h3 class="mt-3 text-3xl font-bold">-</h3>
        </div>

        <div class="p-6 bg-white shadow-sm rounded-xl">
            <p class="text-gray-500">Active Users</p>
            <h3 class="mt-3 text-3xl font-bold">-</h3>
        </div>

        <div class="p-6 bg-white shadow-sm rounded-xl">
            <p class="text-gray-500">Total Admins</p>
            <h3 class="mt-3 text-3xl font-bold">-</h3>
        </div>

    </div>



@endsection

