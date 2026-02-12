<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

route::livewire('/post/create', 'pages::post.⚡create');
