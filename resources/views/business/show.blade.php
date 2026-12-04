<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" href="@yield('favicon', asset('assets/images/logo/logo.png'))">

    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @php
    $url = Request::fullUrl();
    $title = $business->name ?? 'Taste of Indonesia Business';
    $description = strip_tags(Str::limit($business->description ?? '', 160));
    // default image/logo
    $image = asset('assets/images/logo/logo.png');
    if (!empty($business->logo)) {
    $image = asset('storage/' . $business->logo);
    }
    // keywords – kalau ada field meta_keywords kita ambil dari situ,
    // kalau tidak ada, pakai fallback
    $keywords = $business->meta_keywords
    ?? 'Indonesian cuisine, Taste of Indonesia, Indonesian food business, culinary, restaurant';
    // author optional
    $author = $business->owner->name ?? 'Taste of Indonesia';
    @endphp

    <!-- Primary Meta Tags -->
    <meta name="title" content="{{ $title }}">
    <meta name="description" content="{{ $description }}">
    <meta name="keywords" content="{{ $keywords }}">
    <meta name="author" content="{{ $author }}">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $url }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ $image }}">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="{{ $url }}">
    <meta property="twitter:title" content="{{ $title }}">
    <meta property="twitter:description" content="{{ $description }}">
    <meta property="twitter:image" content="{{ $image }}">

    <title>{{ $title }}</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- for icons  -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <!-- bootstrap  -->
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <!-- for swiper slider  -->
    <link rel="stylesheet" href="{{ asset('assets/css/swiper-bundle.min.css') }}">

    <!-- fancy box  -->
    <link rel="stylesheet" href="{{ asset('assets/css/jquery.fancybox.min.css') }}">

    <!-- custom css  -->
    <link rel="stylesheet" href="{{ asset('assets/css/show.css') }}">

</head>

<body class="body-fixed">
    @include('partials.navbar')

    <!-- header ends  -->
    <section class="two-col-sec section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-5">
                    <div class="sec-img mt-5">
                        <img src="{{ $business->logo ? asset('storage/' . $business->logo) : asset('assets/images/logo/logo.png') }}"
                            alt="{{ $business->name_business }}">

                        <!-- Menampilkan Unique Code -->
                        <a href="{{ asset('storage/' . $business->document) }}" target="_blank">
                            <p>{{ $business->unique_code ?? '' }}</p>
                        </a>

                    </div>

                </div>
                <div class="col-lg-7">

                    <div class="sec-text-hero">
                        <h2>{{ $business->name }}</h2>

                        {{-- Status Order --}}
                        @if ($business->orders_status === 'approved')
                        <span class="badge bg-success text-light" style="font-size: 0.7rem;">
                            Open for Orders on this platform
                        </span>
                        @elseif ($business->orders_status === 'pending')
                        <span class="badge bg-warning text-dark" style="font-size: 0.7rem;">
                            Orders Pending Approval
                        </span>
                        @else
                        <span class="badge bg-secondary text-light" style="font-size: 0.7rem;">
                            Not accepting orders on this platform
                        </span>
                        @endif

                        {{-- Status Open/Close --}}
                        @if ($business->is_open)
                        <span class="badge bg-primary text-light" style="font-size: 0.7rem; margin-top: 5px; margin-bottom: 10px;">
                            Business is Open Now
                        </span>
                        @else
                        <span class="badge bg-secondary text-light" style="font-size: 0.7rem; margin-top: 5px; margin-bottom: 10px;">
                            Business is Closed
                        </span>
                        @endif

                        <h3>
                            {{ $business->type->title ?? 'N/A' }} -
                            @foreach ($business->food_categories as $category)
                            {{ $category->title }}{{ !$loop->last ? ', ' : '' }}
                            @endforeach
                        </h3>
                        <p>Updated On: {{ \Carbon\Carbon::parse($business->updated_at)->format('D F d, Y \a\t gA') }}</p>
                        <p>{{ $business->description }}</p>
                    </div>


                    <div class="container-hero">
                        <div class="card">
                            <div class="circle">
                                <img src="{{ asset('assets/images/icon/location.png') }}">
                            </div>
                            <div class="content">
                                <h2>Address</h2>

                                @if($business->address)
                                {{-- Ada alamat utama --}}
                                <p>{{ $business->address }}</p>

                                @if($business->pickupLocations->count() > 0)
                                <small class="text-muted">
                                    Pickup locations available at:
                                    @foreach($business->pickupLocations as $pickup)
                                    {{ $pickup->name }}@if(!$loop->last), @endif
                                    @endforeach
                                </small>
                                @endif

                                @elseif($business->pickupLocations->count() > 0)
                                {{-- Tidak ada alamat utama, tapi ada pickup location --}}
                                <p>
                                    <small class="text-muted">
                                        No main address available. Pickup locations available at:
                                    </small>
                                    @foreach($business->pickupLocations as $pickup)
                                    {{ $pickup->name }}@if(!$loop->last), @endif
                                    @endforeach
                                </p>

                                @else
                                {{-- Tidak ada apa-apa --}}
                                <p>No address available</p>
                                @endif
                            </div>
                        </div>

                        {{-- Iframe hanya tampil jika ada alamat utama / iframe_url --}}
                        @if($business->iframe_url)
                        <div class="large-box">
                            <iframe src="{{ $business->iframe_url }}" allowfullscreen="" loading="lazy"></iframe>
                        </div>
                        @else
                        <div class="average-rating text-center p-4">
                            {{-- Rating average --}}
                            <h4 class="mb-2">Average Rating</h4>
                            <div class="rating d-inline-block">
                                @php
                                $rating = $business->average_rating; // ini sudah dari accessor
                                @endphp

                                {{-- Tampilkan bintang --}}
                                @for ($i = 1; $i <= 5; $i++)
                                    @if($i <=floor($rating))
                                    <i class="fas fa-star text-warning"></i>
                                    @elseif($i - $rating < 1 && $rating - floor($rating)>= 0.5)
                                        {{-- contoh setengah bintang jika perlu --}}
                                        <i class="fas fa-star-half-alt text-warning"></i>
                                        @else
                                        <i class="far fa-star text-warning"></i>
                                        @endif
                                        @endfor

                                        <span class="ms-2">{{ number_format($rating, 1) }}/5.0</span>
                            </div>
                        </div>
                        @endif
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- Business Overview  -->
    <section class="book-table section bg-light">
        <div class="book-table-shape">
            <img src="{{ asset('assets/images/table-leaves-shape.png') }}" alt="">
        </div>

        <div class="book-table-shape book-table-shape2">
            <img src="{{ asset('assets/images/table-leaves-shape.png') }}" alt="">
        </div>

        <div class="sec-wp">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12 text-center mb-4">
                        <div class="logo-container">
                            <img src="{{ asset('assets/images/logo/Logo-ICAV.png') }}" alt="Logo 1" class="logo mx-3" style="width: 80px; height: auto;">
                            <img src="{{ asset('assets/images/logo/Logo-Atdag-Canberra.png') }}" alt="Logo 2" class="logo mx-3" style="width: 120px; height: auto;">
                        </div>
                    </div>
                    <div class="col-lg-12">
                        <div class="sec-title text-center mb-5">
                            <p class="sec-sub-title mb-3">{{ $business->name }}</p>
                            <h2 class="h2-title">
                                {{ $business->type?->title ?? 'Business' }} Overview
                            </h2>
                            <div class="sec-title-shape mb-4">
                                <img src="{{ asset('assets/images/title-shape.svg') }}" alt="">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="book-table-info">
                    <div class="row align-items-center">

                        <div class="col-lg-4">
                            <div class="open-hours-card p-4 rounded shadow-sm">
                                <h4 class="mb-3 text-center">Opening Hours</h4>
                                @if(!empty($business->open_hours))
                                <table class="table table-borderless mb-0">
                                    <tbody>
                                        @foreach($business->open_hours as $day => $hours)
                                        <tr>
                                            <td class="fw-bold">{{ ucfirst($day) }}</td>
                                            <td class="text-end">{{ $hours }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @else
                                <p class="text-center mb-0">Open hours are not available.</p>
                                @endif
                            </div>
                        </div>

                        <!-- Social Media -->
                        <div class="col-lg-4">
                            <div class="call-now text-center">
                                <div class="media-sosial">
                                    <div class="icon-container">
                                        @if(!empty($business->media_social))
                                        <div class="grid-icons">
                                            @foreach($business->media_social as $media)
                                            <div class="icon-medsos">
                                                @switch($media['platform'])
                                                @case('website')
                                                <a href="{{ $media['link'] }}" target="_blank">
                                                    <i class="uil uil-globe icon-orange"></i>
                                                </a>
                                                @break
                                                @case('instagram')
                                                <a href="{{ $media['link'] }}" target="_blank">
                                                    <i class="uil uil-instagram icon-orange"></i>
                                                </a>
                                                @break
                                                @case('facebook')
                                                <a href="{{ $media['link'] }}" target="_blank">
                                                    <i class="uil uil-facebook icon-orange"></i>
                                                </a>
                                                @break
                                                @case('twitter')
                                                <a href="{{ $media['link'] }}" target="_blank">
                                                    <i class="uil uil-twitter icon-orange"></i>
                                                </a>
                                                @break
                                                @case('tiktok')
                                                <a href="{{ $media['link'] }}" target="_blank">
                                                    <i class="uil uil-music icon-orange"></i>
                                                </a>
                                                @break
                                                @case('youtube')
                                                <a href="{{ $media['link'] }}" target="_blank">
                                                    <i class="uil uil-youtube icon-orange"></i>
                                                </a>
                                                @break
                                                @endswitch

                                            </div>
                                            @endforeach
                                        </div>
                                        @else
                                        <p>No social media links available.</p>
                                        @endif
                                    </div>

                                    <h3>Media Social</h3>
                                </div>
                            </div>
                        </div>


                        <!-- Services -->
                        <div class="col-lg-4">
                            <div class="table-title text-center">
                                <h3>Services</h3>
                                @if(!empty($business->services))
                                <p>{{ implode(', ', $business->services) }}</p>
                                @else
                                <p>No services available.</p>
                                @endif
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>

    </section>

    <!-- Catalogue Menu  -->
    <section style="background-image: url(assets/images/menu-bg.png);"
        class="our-menu section bg-light repeat-img" id="menu">
        <div class="sec-wp">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="sec-title text-center mb-5">
                            <p class="sec-sub-title mb-3">{{ $business->name }}</p>
                            <h2 class="h2-title">
                                @switch($business->type->title)
                                @case('Restaurant')
                                Menus
                                @break

                                @case('Shop')
                                Products
                                @break

                                @default
                                Menus
                                @endswitch
                            </h2>
                            <div class="sec-title-shape mb-4">
                                <img src="{{ asset('assets/images/title-shape.svg') }}" alt="">
                            </div>
                        </div>
                    </div>
                </div>

                @if(!empty($business->menu))
                <div class="catalogue-list">
                    <a href="{{ asset('storage/' . $business->menu) }}"
                        target="_blank"
                        class="catalogue-link">
                        <ion-icon name="document-outline"></ion-icon> Catalogue List
                    </a>
                </div>
                @endif

                @php
                $allCategories = collect();
                foreach ($menus as $menu) {
                $allCategories = $allCategories->merge($menu->categories);
                }
                $allCategories = $allCategories->unique('id');
                @endphp

                <div class="menu-tab-wp">
                    <div class="row">
                        <div class="col-lg-12 m-auto">
                            <div class="menu-tab text-center">
                                <ul class="filters">
                                    <div class="filter-active"></div>
                                    <li class="filter" data-filter=".all">
                                        <img src="{{ asset('assets/images/menu-1.png') }}" alt="" class="icon-filter">
                                        All
                                    </li>
                                    @foreach($allCategories as $cat)
                                    <li class="filter" data-filter=".category-{{ Str::slug($cat->name) }}">
                                        <img src="{{ asset('assets/images/icon/makanan.png') }}" alt="" class="icon-filter">
                                        {{ $cat->name }}
                                    </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Update your existing menu cards to include data-menu-id attribute -->
                <div class="menu-list-row">
                    <div class="row g-xxl-5 bydefault_show-menu" id="menu-list">
                        @foreach($latestMenus as $menu)
                        <div class="col-lg-4 col-sm-6 dish-box-wp all {{ $menu->type }}
                                @foreach($menu->categories as $cat) category-{{ Str::slug($cat->name) }} @endforeach"
                            data-cat="{{ $menu->type }}" data-name="{{ strtolower($menu->name) }}">
                            <div class="dish-box text-center" data-menu-id="{{ $menu->id }}">
                                <div class="dist-img">
                                    <img src="{{ $menu->image ? asset('storage/' . $menu->image) : ($business->logo ? asset('storage/' . $business->logo) : asset('assets/images/logo/logo.png')) }}"
                                        alt="{{ $menu->name }}">
                                </div>

                                <div class="dish-title">
                                    <h3 class="h3-title">{{ $menu->name }}</h3>
                                    <p>{{ $business->name }}</p>
                                </div>
                                <div class="dish-info">
                                    <ul>
                                        <li>
                                            <p>Status</p>
                                            <span class="badge {{ $menu->is_sell ? 'bg-success' : 'bg-danger' }}">
                                                {{ $menu->is_sell ? 'Available' : 'Not for Sale' }}
                                            </span>
                                        </li>
                                        <li>
                                            <p>Stock</p>
                                            <b>{{ $menu->stock > 0 ? $menu->stock : 'Out of stock' }}</b>
                                        </li>
                                    </ul>
                                </div>

                                <div class="dist-bottom-row">
                                    <ul>
                                        <li>
                                            <b>${{ $menu->price }}</b>
                                        </li>
                                        <li>
                                            <form action="{{ route('business.menu', ['slug' => $business->slug]) }}" method="GET">
                                                <input type="hidden" name="product" value="{{ $menu->id }}">
                                                <button type="submit" class="dish-add-btn">
                                                    <i class="fa fa-plus"></i>
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    {{-- Tambahkan ini setelah row --}}
                    <div class="col-12" id="no-data" style="display:none;">
                        <div class="alert alert-warning text-center py-4">
                            <h5 class="mt-3 mb-0">No product found for this filter.</h5>
                            <small class="text-muted">Try changing your search filters.</small>
                        </div>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="{{ route('business.menu', $business->slug) }}" target="_blank" class="viewAllBtn">View All</a>
                </div>

            </div>
        </div>
    </section>

    <!-- Order and Reserve  -->
    <section class="body-order">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="sec-title text-center mb-5">
                        <p class="sec-sub-title mb-3">{{ $business->name }}</p>
                        <div class="about_us">
                            <h2>Delivery & Reservation</h2>
                            <h2>on Other Platforms</h2>
                        </div>
                        <div class="sec-title-shape mb-4">
                            <img src="{{ asset('assets/images/title-shape.svg') }}" alt="">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="container-order-reserve">
            <div class="order-reserve-wrapper">
                <!-- ORDER SECTION -->
                <div class="feature-card order-card">
                    <div class="feature-header">
                        <div class="icon-container-order-reserve">
                            <i class="bi bi-bag-check"></i>
                        </div>
                        <h3>Order from Other Platforms</h3>
                    </div>

                    @if (!empty($business->order))
                    <!-- Order platforms available -->
                    <div class="content-wrapper">
                        <div class="card-body">
                            @if (is_array($business->order) && count($business->order))
                            <div class="platforms-grid">
                                @foreach ($business->order as $item)
                                <a href="{{ $item['link'] ?? '#' }}" target="_blank" class="platform-item">
                                    <div class="platform-icon">
                                        <img src="{{ asset('images/platforms/' . strtolower($item['platform']) . '.png') }}" alt="{{ $item['platform'] ?? 'Unknown' }}">
                                    </div>
                                    <div class="platform-info">
                                        <h6>
                                            {{ $item['platform'] ?? 'Not Available' }}
                                            @if(!empty($item['name']))
                                            - {{ $item['name'] }}
                                            @endif
                                        </h6>
                                        <span class="platform-label">Order Now</span>
                                    </div>
                                </a>
                                @endforeach
                            </div>
                            @else
                            <div class="empty-state">
                                <i class="bi bi-bag-x"></i>
                                <p>No order options available</p>
                            </div>
                            @endif
                        </div>
                    </div>
                    @else
                    <!-- Order not available -->
                    <div class="content-wrapper">
                        <div class="empty-state">
                            <i class="bi bi-bag-dash"></i>
                            <p>Online ordering not available</p>
                        </div>
                    </div>
                    @endif
                </div>

                <!-- DIVIDER -->
                <div class="section-divider">
                    <div class="divider-line"></div>
                    <div class="divider-circle">
                        <span>OR</span>
                    </div>
                    <div class="divider-line"></div>
                </div>

                <!-- RESERVE SECTION -->
                <div class="feature-card reserve-card">
                    <div class="feature-header">
                        <div class="icon-container-order-reserve">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <h3>Reserve via Third-Party Apps</h3>
                    </div>

                    @if (!empty($business->reserve))
                    <!-- Reserve platforms available -->
                    <div class="content-wrapper">
                        <div class="card-body">
                            @if (is_array($business->reserve) && count($business->reserve))
                            <div class="platforms-grid">
                                @foreach ($business->reserve as $item)
                                <a href="{{ $item['link'] ?? '#' }}" target="_blank" class="platform-item">
                                    <div class="platform-icon">
                                        <img src="{{ asset('images/platforms/' . strtolower($item['platform']) . '.png') }}" alt="{{ $item['platform'] ?? 'Unknown' }}">
                                    </div>
                                    <div class="platform-info">
                                        <h6>
                                            {{ $item['platform'] ?? 'Not Available' }}
                                            @if(!empty($item['name']))
                                            - {{ $item['name'] }}
                                            @endif
                                        </h6>
                                        <span class="platform-label">Reserve Now</span>
                                    </div>
                                </a>
                                @endforeach
                            </div>
                            @else
                            <div class="empty-state">
                                <i class="bi bi-bag-x"></i>
                                <p>No reservation options available</p>
                            </div>
                            @endif
                        </div>
                    </div>
                    @else
                    <!-- Reserve not available -->
                    <div class="content-wrapper">
                        <div class="empty-state">
                            <i class="bi bi-bag-dash"></i>
                            <p>Online reservations not available</p>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- Contact business  -->
    <section class="newsletter-sec section pt-0">
        <div class="sec-wp">
            <div class="container">
                <div class="row">
                    <div class="col-lg-8 m-auto">
                        <div class="newsletter-box text-center back-img white-text"
                            style="background-image: url({{ asset('assets/images/satay.jpg') }});">
                            <div class="bg-overlay dark-overlay"></div>
                            <div class="sec-wp">
                                <div class="newsletter-box-text">
                                    <h2 class="h2-title">Get in Touch with This Business</h2>
                                    <p>If you want to place an order or want to find out more about this business</p>
                                </div>
                                <div class="contact-icons">
                                    @if(!empty($business->contact))
                                    @foreach($business->contact as $contact)
                                    @switch($contact['type'])
                                    @case('email')
                                    <a href="mailto:{{ $contact['details'] }}" target="_blank">
                                        <i class="uil uil-envelope"></i>
                                    </a>
                                    @break
                                    @case('wa')
                                    <a href="https://wa.me/{{ $contact['details'] }}" target="_blank">
                                        <i class="uil uil-whatsapp"></i>
                                    </a>
                                    @break
                                    @case('telp')
                                    <a href="tel:{{ $contact['details'] }}">
                                        <i class="uil uil-phone"></i>
                                    </a>
                                    @break
                                    @case('telegram')
                                    <a href="https://t.me/{{ $contact['details'] }}" target="_blank">
                                        <i class="uil uil-telegram"></i>
                                    </a>
                                    @break
                                    @endswitch
                                    @endforeach
                                    @else
                                    <p>No contact information available.</p>
                                    @endif
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if($business->galleries && $business->galleries->count() > 0)
    <!-- Gallery Section -->
    <section class="book-table section bg-light" id="gallery">
        <div class="book-table-shape">
            <img src="assets/images/table-leaves-shape.png" alt="">
        </div>
        <div class="book-table-shape book-table-shape2">
            <img src="assets/images/table-leaves-shape.png" alt="">
        </div>

        <div class="sec-wp">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="sec-title text-center mb-5">
                            <p class="sec-sub-title mb-3">{{ $business->name }}</p>
                            <div class="about_us">
                                <h2>Here is the</h2>
                                <h2>Gallery of <span class="rasa-text">{{ $business->name }}</span></h2>
                            </div>
                            <div class="sec-title-shape mb-4">
                                <img src="{{ asset('assets/images/title-shape.svg') }}" alt="">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-10 m-auto">
                        <div class="book-table-img-slider" id="icon">
                            <div class="swiper-wrapper">
                                @foreach($business->galleries as $gallery)
                                <a href="{{ asset('storage/' . $gallery->image) }}" data-fancybox="table-slider"
                                    class="book-table-img back-img swiper-slide"
                                    style="background-image: url({{ asset('storage/' . $gallery->image) }})"></a>
                                @endforeach
                            </div>
                            <div class="swiper-button-wp">
                                <div class="swiper-button-prev swiper-button"><i class="uil uil-angle-left"></i></div>
                                <div class="swiper-button-next swiper-button"><i class="uil uil-angle-right"></i></div>
                            </div>
                            <div class="swiper-pagination"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- Testimonial -->
    <section class="testimonials section bg-light">
        <div class="sec-wp">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="sec-title text-center mb-5">
                            <p class="sec-sub-title mb-3">{{ $business->name }}</p>
                            <h2 class="h2-title">Testimonials</h2>
                            <div class="sec-title-shape mb-4">
                                <img src="{{ asset('assets/images/title-shape.svg') }}" alt="">
                            </div>
                            <p class="sec-sub-title mb-3"></p>
                        </div>

                    </div>
                </div>
                <div class="menu-tab-wp">
                    <div class="row">
                        <div class="col-lg-12 m-auto">
                            <div class="menu-tab text-center">
                                <ul class="filters">
                                    <form method="GET" action="{{ route('business.show', ['slug' => $business->slug]) }}">
                                        <li class="sort">
                                            <label for="rating" class="label">Filter by Rating:</label>
                                            <select name="rating" id="rating" class="form-select">
                                                <option value="">All</option>
                                                @for($i = 1; $i <= 5; $i++)
                                                    <option value="{{ $i }}" {{ request('rating') == $i ? 'selected' : '' }}>{{ $i }} Star</option>
                                                    @endfor
                                            </select>
                                        </li>

                                        <li class="sort">
                                            <label for="order" class="label">Sort by:</label>
                                            <select name="order" id="order" class="form-select">
                                                <option value="newest" {{ request('order') == 'newest' ? 'selected' : '' }}>Newest</option>
                                                <option value="oldest" {{ request('order') == 'oldest' ? 'selected' : '' }}>Oldest</option>
                                            </select>
                                        </li>

                                        <li class="sort">
                                            <button type="submit" class="button-filter">Apply Filter</button>
                                        </li>
                                    </form>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                @if(auth()->check())
                @php
                $userTestimonials = $testimonials->where('user_id', auth()->id());
                @endphp

                @if($userTestimonials->isNotEmpty())
                <div class="mt-5">
                    <h4 class="text-center mb-4">📝 Your Review for this Business</h4>

                    <div class="swiper-container user-review-slider">
                        <div class="swiper-wrapper">
                            @foreach($userTestimonials as $userTestimonial)
                            <div class="swiper-slide">
                                <div class="testimonials-box">
                                    <div class="testimonial-box-top">
                                        {{-- Foto produk yang direview (opsional) --}}
                                        <div class="testimonials-box-img back-img"
                                            style="background-image: url({{ $userTestimonial->image_url_product ?? $userTestimonial->photo_url ?? asset('default.png') }});">
                                        </div>

                                        {{-- Bintang rating --}}
                                        <div class="star-rating-wp">
                                            <div class="star-rating">
                                                <span class="star-rating__fill" style="width:{{ $userTestimonial->rating * 20 }}%"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="testimonials-box-text">
                                        <h3 class="h3-title">
                                            {{ $userTestimonial->name ?? auth()->user()->name }}
                                        </h3>

                                        <div class="testimonial-date mb-2">
                                            <span class="date-icon"><i class="uil uil-calendar-alt"></i></span>
                                            <span class="date-text">{{ \Carbon\Carbon::parse($userTestimonial->publishedAtDate)->format('M d, Y g:i A') }}</span>
                                        </div>

                                        <p class="testimonial-description">
                                            {{ $userTestimonial->description }}
                                        </p>

                                        {{-- Gambar testimonial (opsional) --}}
                                        @if($userTestimonial->image_url)
                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            <img src="{{ $userTestimonial->image_url }}"
                                                alt="Testimonial Image"
                                                class="img-fluid rounded"
                                                style="width:100px; height:100px; object-fit:cover;">
                                        </div>
                                        @endif

                                        {{-- Like count --}}
                                        <div class="mt-3">
                                            <p class="text-muted small">{{ $userTestimonial->likes->count() }} people found this helpful</p>
                                        </div>

                                        {{-- Balasan seller (opsional) --}}
                                        @if($userTestimonial->reply)
                                        <div class="bg-light p-2 mt-3 rounded border">
                                            <strong>{{ $userTestimonial->replier->name ?? 'Penjual' }} <span class="badge bg-success">Penjual</span></strong>
                                            <small class="text-muted"> - {{ \Carbon\Carbon::parse($userTestimonial->replied_at)->diffForHumans() }}</small>
                                            <p class="mb-0 mt-1">{{ $userTestimonial->reply }}</p>
                                        </div>
                                        @endif

                                        {{-- Tombol edit & hapus --}}
                                        <div class="d-flex justify-content-between mt-3">
                                            <button
                                                class="btn btn-sm btn-outline-primary"
                                                onclick="showEditTestimonialModal({{ $userTestimonial->id }}, '{{ addslashes($userTestimonial->description) }}', {{ $userTestimonial->rating }})">
                                                ✏️ Edit
                                            </button>

                                            <form action="{{ route('testimonial.destroy', $userTestimonial->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this testimonial?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    🗑️ Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <!-- Navigasi swiper -->
                        <div class="swiper-pagination"></div>
                        <div class="swiper-button-wp">
                            <div class="swiper-button-prev swiper-button"><i class="uil uil-angle-left"></i></div>
                            <div class="swiper-button-next swiper-button"><i class="uil uil-angle-right"></i></div>
                        </div>
                    </div>
                </div>
                @endif
                @endif


                <div class="swiper-container team-slider">
                    @if($testimonials->isEmpty())
                    <div class="alert alert-warning text-center">
                        No testimonials found
                    </div>
                    @else
                    <div class="swiper-wrapper">
                        @foreach($testimonials as $testimonial)
                        <div class="swiper-slide">
                            <div class="testimonials-box">
                                <div class="testimonial-box-top">
                                    <div class="testimonials-box-img back-img"
                                        style="background-image: url({{ $testimonial->photo_url }});">
                                    </div>

                                    <div class="star-rating-wp">
                                        <div class="star-rating">
                                            <span class="star-rating__fill" style="width:{{ $testimonial->rating * 20 }}%"></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="testimonials-box-text">
                                    <h3 class="h3-title">
                                        {{ $testimonial->user->name ?? $testimonial->name ?? 'Anonim' }}
                                    </h3>

                                    {{-- Produk yang direview --}}
                                    @if($testimonial->order && $testimonial->order->items->isNotEmpty())
                                    <div class="mb-3">
                                        <small class="text-muted">Purchased products:</small>
                                        <div class="d-flex flex-wrap gap-2 mt-1">
                                            @foreach($testimonial->order->items as $item)
                                            <div class="d-flex align-items-center border rounded p-2" style="max-width:200px;">
                                                @if($item->product && $item->product->image)
                                                <img src="{{ asset('storage/' . $item->product->image) }}"
                                                    alt="{{ $item->product->name }}"
                                                    class="me-2 rounded"
                                                    style="width:40px; height:40px; object-fit:cover;">
                                                @endif
                                                <span class="small">{{ $item->product->name ?? 'Produk tidak ditemukan' }}</span>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif

                                    <div class="testimonial-date mb-2">
                                        <span class="date-icon"><i class="uil uil-calendar-alt"></i></span>
                                        <span class="date-text">{{ \Carbon\Carbon::parse($testimonial->publishedAtDate)->format('M d, Y g:i A') }}</span>
                                    </div>

                                    <p class="testimonial-description" data-description="{{ $testimonial->description }}">
                                        {{ $testimonial->description }}
                                    </p>

                                    {{-- Gambar testimonial (bisa banyak) --}}
                                    @if($testimonial->images->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        @foreach($testimonial->images as $img)
                                        <img src="{{ asset('storage/' . $img->image_path) }}"
                                            alt="Testimonial Image"
                                            class="img-fluid rounded"
                                            style="width:100px; height:100px; object-fit:cover;">
                                        @endforeach
                                    </div>
                                    @endif

                                    {{-- Apakah komentar ini membantu? --}}
                                    <div class="mt-3">
                                        @auth
                                        @if($testimonial->likes->contains('user_id', auth()->id()))
                                        <span class="text-success">👍 Thanks for your feedback!</span>
                                        @else
                                        <form method="POST" action="{{ route('testimonial.like', $testimonial) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-link p-0 m-0 align-baseline text-primary">
                                                👍 Was this review helpful?
                                            </button>
                                        </form>
                                        @endif
                                        @else
                                        <a href="{{ route('login') }}" class="text-primary">👍 Login untuk memberi Like</a>
                                        @endauth
                                        <p class="text-muted small mt-1">{{ $testimonial->likes->count() }} orang merasa terbantu</p>
                                    </div>

                                    {{-- Balasan seller (kalau ada) --}}
                                    @if($testimonial->reply)
                                    <div class="bg-light p-2 mt-3 rounded border">
                                        <strong>{{ $testimonial->replier->name ?? 'Admin' }} <span class="badge bg-success">Seller</span></strong>
                                        <small class="text-muted"> - {{ \Carbon\Carbon::parse($testimonial->replied_at)->diffForHumans() }}</small>
                                        <p class="mb-0 mt-1">{{ $testimonial->reply }}</p>
                                    </div>
                                    @endif
                                </div>

                            </div>
                        </div>

                        @endforeach
                    </div>
                    @endif

                    <!-- Add Pagination -->
                    <div class="swiper-pagination"></div>
                    <!-- Add Navigation -->
                    <div class="swiper-button-wp">
                        <div class="swiper-button-prev swiper-button">
                            <i class="uil uil-angle-left"></i>
                        </div>
                        <div class="swiper-button-next swiper-button">
                            <i class="uil uil-angle-right"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="text-center mt-0">
            @if(auth()->check())
            <button class="button-add-testimonial" data-bs-toggle="modal" data-bs-target="#addTestimonialModal">
                Add Your Testimonial
            </button>
            @else
            <a href="{{ route('login') }}" class="button-add">Login to Add Testimonial</a>
            @endif
        </div>

    </section>

    <!-- Edit Testimonial Modal -->
    <div class="modal fade" id="editTestimonialModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="" id="editTestimonialForm">
                @csrf
                @method('PUT')
                <input type="hidden" id="editTestimonialId" name="testimonial_id">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Fix Up Your Review</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editTestimonialDescription" class="form-label">What’d ya think?</label>
                            <textarea id="editTestimonialDescription" name="description" class="form-control"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="editTestimonialRating" class="form-label">Rate it, mate!</label>
                            <input type="number" id="editTestimonialRating" name="rating" min="1" max="5" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">Save it, mate!</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Testimonial Modal -->
    <div id="testimonialModal" class="modal-testimoni-description" style="display: none;">
        <div class="modal-content-modal-testimoni-description">
            <span class="close-modal">&times;</span>
            <div class="modal-header-section">
                <div class="modal-author-info" id="modalAuthorInfo">
                    <div id="modalAuthorImage" class="modal-author-image"></div>
                    <div class="modal-author-name" id="modalAuthorName"></div>
                </div>
                <div class="modal-rating-date" id="modalRatingDate">
                    <!-- Rating and date will be populated by JS -->
                </div>
            </div>
            <div class="modal-divider"></div>
            <div class="modal-body-section">
                <div class="quote-icon">"</div>
                <p id="modalDescription"></p>
                <div class="quote-icon quote-right">"</div>
            </div>
        </div>
    </div>

    <!-- Modal Add Testimonial -->
    <div id="customModal" class="modal">
        <div class="modal-content-testimonial">
            <div class="modal-header">
                <h2>Add Your Testimonial</h2>
                <span class="close-button">&times;</span>
            </div>

            <div class="modal-body">
                <form id="testimonialForm" method="POST" action="{{ route('testimonial.store', ['slug' => $business->slug]) }}">
                    @csrf
                    <div class="form-group">
                        <label for="description">Your Experience</label>
                        <textarea id="description" name="description" rows="4" placeholder="Tell us about your experience..." required></textarea>
                    </div>

                    <div class="form-group rating-group">
                        <label>Your Rating</label>
                        <div class="star-rating-input">
                            <input type="radio" id="star5" name="rating" value="5" required><label for="star5" title="5 stars">★</label>
                            <input type="radio" id="star4" name="rating" value="4" required><label for="star4" title="4 stars">★</label>
                            <input type="radio" id="star3" name="rating" value="3" required><label for="star3" title="3 stars">★</label>
                            <input type="radio" id="star2" name="rating" value="2" required><label for="star2" title="2 stars">★</label>
                            <input type="radio" id="star1" name="rating" value="1" required><label for="star1" title="1 star">★</label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="cancel-button">Cancel</button>
                        <button type="submit" class="submit-button">Submit Testimonial</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Other Businesses  -->
    <section style="background-image: url(assets/images/menu-bg.png);" class="our-menu section bg-light repeat-img" id="menu">
        <div class="sec-wp">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="sec-title text-center mb-5">
                            <p class="sec-sub-title mb-3">Other Businesses</p>
                            <h2 class="h2-title">Explore Other <span>Shops & Restaurants!</span></h2>
                            <div class="sec-title-shape mb-4">
                                <img src="{{ asset('assets/images/title-shape.svg') }}" alt="">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Category Filters -->
                <div class="menu-tab-wp">
                    <div class="row">
                        <div class="col-lg-12 m-auto">
                            <div class="menu-tab text-center">
                                <ul class="filters">
                                    <div class="filter-active"></div>
                                    <li class="filter" data-filter=".all">
                                        <img src="{{ asset('assets/images/icon-all.png') }}" alt="" class="icon-filter"> All
                                    </li>
                                    <li class="filter" data-filter=".shop">
                                        <img src="{{ asset('assets/images/toko.png') }}" alt="" class="icon-filter"> Shop
                                    </li>
                                    <li class="filter" data-filter=".restaurant">
                                        <img src="{{ asset('assets/images/restoran.png') }}" alt="" class="icon-filter"> Restaurant
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Shops and Restaurant Items -->
                <div class="menu-list-row">
                    <div class="row g-xxl-5 bydefault_show" id="menu-dish">
                        @foreach($otherBusinesses as $otherBusiness)
                        <div class="col-lg-4 col-sm-6 dish-box-wp all {{ strtolower($otherBusiness->type->title ?? 'all') }}" data-cat="{{ strtolower($otherBusiness->type->title ?? 'all') }}">
                            <div class="dish-box text-center">
                                <div class="dist-img">
                                    <img src="{{ $otherBusiness->logo ? asset('storage/' . $otherBusiness->logo) : asset('assets/images/logo/logo.png') }}" alt="{{ $otherBusiness->name }}">
                                </div>
                                <div class="dish-rating">
                                    {{ number_format($otherBusiness->average_rating, 1) }}
                                    <i class="uil uil-star"></i>
                                </div>
                                <div class="dish-title">
                                    <h3 class="h3-title">{{ $otherBusiness->name }}</h3>
                                    {{-- Status buka/tutup toko --}}
                                    @if ($otherBusiness->is_open)
                                    <span class="badge bg-primary text-light ms-2" style="font-size: 0.7rem;">
                                        Open Now
                                    </span>
                                    @else
                                    <span class="badge bg-secondary text-light ms-2" style="font-size: 0.7rem;">
                                        Closed Now
                                    </span>
                                    @endif

                                    {{-- Status order di platform --}}
                                    @if ($otherBusiness->orders_status === 'approved')
                                    <span class="badge bg-success text-light ms-2" style="font-size: 0.7rem;">
                                        Order Available
                                    </span>
                                    @elseif ($otherBusiness->orders_status === 'pending')
                                    <span class="badge bg-warning text-dark ms-2" style="font-size: 0.7rem;">
                                        Order Pending
                                    </span>
                                    @else
                                    <span class="badge bg-dark text-light ms-2" style="font-size: 0.7rem;">
                                        Not Accepting Orders
                                    </span>
                                    @endif

                                    <!-- Unique Code (opsional kalau ada dokumen) -->
                                    @if($otherBusiness->document)
                                    <a href="{{ asset('storage/' . $otherBusiness->document) }}" target="_blank" class="">
                                        <p style="font-weight: bold;">{{ $otherBusiness->unique_code ?? '' }}</p>
                                    </a>
                                    @endif

                                    <p>{{ $otherBusiness->type->title ?? 'N/A' }}</p>
                                </div>

                                <!-- Business Info -->
                                <div class="info-container">
                                    <div class="info-item">
                                        <i class="uil uil-location-point"></i>
                                        <div>
                                            @if($otherBusiness->address)
                                            <p>{{ $otherBusiness->address }}</p>
                                            @if($otherBusiness->pickupLocations->count() > 0)
                                            <small class="text-muted">
                                                Pickup locations available at:
                                                @foreach($otherBusiness->pickupLocations as $pickup)
                                                {{ $pickup->name }}@if(!$loop->last), @endif
                                                @endforeach
                                            </small>
                                            @endif
                                            @elseif($otherBusiness->pickupLocations->count() > 0)
                                            <p>
                                                <small class="text-muted">
                                                    No main address available. Pickup locations available at:
                                                </small>
                                                @foreach($otherBusiness->pickupLocations as $pickup)
                                                {{ $pickup->name }}@if(!$loop->last), @endif
                                                @endforeach
                                            </p>
                                            @else
                                            <p>No address available</p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="info-item">
                                        <i class="uil uil-utensils"></i>
                                        <p>
                                            @forelse ($otherBusiness->food_categories as $category)
                                            {{ $category->title }}{{ !$loop->last ? ', ' : '' }}
                                            @empty
                                            <span class="text-muted" style="font-size: 0.85rem;">
                                                No categories available
                                            </span>
                                            @endforelse
                                        </p>
                                    </div>
                                </div>

                                <hr>
                                <div class="menu-tab text-center">
                                    <ul>
                                        <div class="filter-active-data"></div>
                                        <li class="filter-data active">
                                            <a href="{{ route('business.show', $otherBusiness->slug) }}">
                                                <img src="{{ asset('assets/images/icon-all.png') }}" alt="Filter All" class="icon-filter"> Details
                                            </a>
                                        </li>
                                        <li class="">
                                            <a href="{{ $otherBusiness->location }}" target="_blank">
                                                <img src="{{ asset('assets/images/toko.png') }}" alt="Filter Toko" class="icon-filter"> Maps
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="button-container">
                    <a href="{{ route('tokorestoran') }}" class="view-all-button">View All</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Customer Service -->
    <div class="bg-pattern bg-light repeat-img"
        style="background-image: url(assets/images/blog-pattern-bg.png);">

        <section class="newsletter-sec section pt-0" id="contact">
            <div class="sec-wp">
                <div class="container-calendar">
                    <div class="row">
                        <div class="col-lg-8 m-auto">
                            <div class="newsletter-box text-center back-img white-text"
                                style="background-image: url({{ asset('assets/images/news.jpg') }});">
                                <div class="bg-overlay dark-overlay"></div>
                                <div class="sec-wp">
                                    <div class="newsletter-box-text">
                                        <h2 class="h2-title">Contact Customer Service</h2>
                                        <p>If you have any questions or need assistance,
                                            please reach out to our customer service team.</p>
                                    </div>
                                    <div class="contact-icons">
                                        <a href="https://web.facebook.com/TradeAttache?_rdc=1&_rdr#" target="_blank">
                                            <i class="uil uil-facebook-f"></i>
                                        </a>
                                        <a href="https://www.instagram.com/atdag_canberra/" target="_blank">
                                            <i class="uil uil-instagram"></i>
                                        </a>
                                        <a href="https://www.youtube.com/@atdag_canberra" target="_blank">
                                            <i class="uil uil-youtube"></i>
                                        </a>
                                        <a href="https://www.tiktok.com/@atdag_canberra" target="_blank">
                                            <i class="fab fa-tiktok"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    @include('partials.footer')

    <script
        type="module"
        src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script
        nomodule
        src="https://unpkg.com/ionicons@5.5.2/dist/ionicons.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/swiper@8/swiper-bundle.min.js"></script>
    <!-- jquery  -->
    <script src="{{ asset('assets/js/jquery-3.5.1.min.js') }}"></script>
    <!-- bootstrap -->
    <script src="{{ asset('assets/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/js/popper.min.js') }}"></script>

    <!-- fontawesome  -->
    <script src="{{ asset('assets/js/font-awesome.min.js') }}"></script>

    <!-- swiper slider  -->
    <script src="{{ asset('assets/js/swiper-bundle.min.js') }}"></script>

    <!-- mixitup -- filter  -->
    <script src="{{ asset('assets/js/jquery.mixitup.min.js') }}"></script>

    <!-- fancy box  -->
    <script src="{{ asset('assets/js/jquery.fancybox.min.js') }}"></script>

    <!-- parallax  -->
    <script src="{{ asset('assets/js/parallax.min.js') }}"></script>

    <!-- gsap  -->
    <script src="{{ asset('assets/js/gsap.min.js') }}"></script>

    <!-- scroll trigger  -->
    <script src="{{ asset('assets/js/ScrollTrigger.min.js') }}"></script>
    <!-- scroll to plugin  -->
    <script src="{{ asset('assets/js/ScrollToPlugin.min.js') }}"></script>
    <!-- rellax  -->
    <!-- <script src="{{ asset('assets/js/rellax.min.js') }}"></script> -->
    <!-- <script src="{{ asset('assets/js/rellax-custom.js') }}"></script> -->
    <!-- smooth scroll  -->
    <script src="{{ asset('assets/js/smooth-scroll.js') }}"></script>
    <!-- custom js  -->
    <script src="{{ asset('assets/main.js') }}"></script>

    <!-- JavaScript for Modal Functionality -->
    <script src="{{ asset('js/cart.js') }}"></script>

    <script>
        /**
         * Swiper Initialization
         * This initializes the Swiper carousel for testimonials with responsive settings.
         */
        var swiper = new Swiper('.swiper-container', {
            slidesPerView: 4, // Display 4 testimonials by default
            spaceBetween: 30, // Space between testimonials
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            breakpoints: {
                1024: {
                    slidesPerView: 3, // Show 3 testimonials on large screens
                },
                768: {
                    slidesPerView: 2, // Show 2 testimonials on medium screens
                },
                480: {
                    slidesPerView: 1, // Show 1 testimonial on small screens
                }
            }
        });

        /**
         * Toggle Dropdown Menu
         * This function toggles the visibility of the dropdown menu.
         */
        function toggleDropdown() {
            const menu = document.getElementById('dropdownMenu');
            menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
        }

        /**
         * Close Dropdown Menu on Outside Click
         * This event listener closes the dropdown if a click occurs outside the profile image.
         */
        window.addEventListener('click', function(event) {
            const dropdown = document.getElementById('dropdownMenu');
            const profileImage = document.querySelector('.profile-image');
            if (!profileImage.contains(event.target)) {
                dropdown.style.display = 'none';
            }
        });

        /**
         * Modal Handling
         * Handles the opening and closing of the custom modal for adding testimonials.
         */
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('customModal');
            const openButton = document.querySelector('.button-add-testimonial'); // Button to open modal
            const closeButton = modal.querySelector('.close-button'); // Close button
            const cancelButton = modal.querySelector('.cancel-button'); // Cancel button

            /**
             * Open Modal
             * Displays the modal when the add testimonial button is clicked.
             */
            const openModal = () => {
                modal.style.display = 'block';
            };

            /**
             * Close Modal
             * Hides the modal when the close or cancel button is clicked.
             */
            const closeModal = () => {
                modal.style.display = 'none';
            };

            // Add event listeners for opening and closing modal
            openButton.addEventListener('click', openModal);
            closeButton.addEventListener('click', closeModal);
            cancelButton.addEventListener('click', closeModal);

            /**
             * Close Modal on Outside Click
             * Closes the modal when clicking outside the modal content.
             */
            window.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });
        });
    </script>

    <script>
        /**
         * Swiper Initialization
         * This script initializes the Swiper slider with pagination, navigation, and looping functionality.
         */
        const swiper = new Swiper('.swiper-container', {
            pagination: {
                el: '.swiper-pagination', // Enables pagination dots
                clickable: true // Allows clicking on pagination dots to navigate
            },
            navigation: {
                nextEl: '.swiper-button-next', // Next slide button
                prevEl: '.swiper-button-prev' // Previous slide button
            },
            loop: true, // Enables infinite loop
        });
    </script>

    <script>
        /**
         * PDF Viewer Button
         * Redirects users to the PDF file when the "View PDF" button is clicked.
         */
        document.getElementById('viewPdfButton').addEventListener('click', function() {
            const pdfUrl = "{{ asset('storage/' . $business->menu) }}"; // Direct URL to the PDF file
            window.location.href = pdfUrl; // Redirects to a new page
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const descriptions = document.querySelectorAll('.testimonial-description');
            const modal = document.getElementById('testimonialModal');
            const modalDesc = document.getElementById('modalDescription');
            const modalAuthorInfo = document.getElementById('modalAuthorInfo');
            const modalAuthorImage = document.getElementById('modalAuthorImage');
            const modalAuthorName = document.getElementById('modalAuthorName');
            const modalRatingDate = document.getElementById('modalRatingDate');
            const closeModal = document.querySelector('.close-modal');

            // Function to open modal
            function openModal() {
                modal.style.display = 'flex';
                setTimeout(() => {
                    modal.classList.add('active');
                }, 10);
            }

            // Function to close modal
            function closeModalFunc() {
                modal.classList.remove('active');
                setTimeout(() => {
                    modal.style.display = 'none';
                }, 300);
            }

            descriptions.forEach(desc => {
                desc.addEventListener('click', function() {
                    const testimonialBox = this.closest('.testimonials-box');
                    const fullText = this.getAttribute('data-description');
                    const authorName = testimonialBox.querySelector('.h3-title').textContent.trim();

                    // Get the background image URL from the testimonial box
                    const testimonialImageEl = testimonialBox.querySelector('.testimonials-box-img');
                    const backgroundImageStyle = window.getComputedStyle(testimonialImageEl).backgroundImage;

                    // Set description text
                    modalDesc.textContent = fullText;

                    // Set author name and image separately
                    modalAuthorName.textContent = authorName;
                    modalAuthorImage.style.backgroundImage = backgroundImageStyle;

                    // Try to get rating and date if they exist
                    const ratingElement = testimonialBox.querySelector('.star-rating');
                    const dateElement = testimonialBox.querySelector('.testimonial-date');

                    let ratingDateHTML = '<div class="modal-rating-date-container">';

                    if (ratingElement) {
                        const ratingClone = ratingElement.cloneNode(true);
                        ratingDateHTML += '<div class="modal-rating">' + ratingClone.outerHTML + '</div>';
                    }

                    if (dateElement) {
                        const dateClone = dateElement.cloneNode(true);
                        ratingDateHTML += '<div class="modal-date">' + dateClone.innerHTML + '</div>';
                    }

                    ratingDateHTML += '</div>';
                    modalRatingDate.innerHTML = ratingDateHTML;

                    // Open modal
                    openModal();
                });
            });

            // Close modal when clicking X
            closeModal.addEventListener('click', closeModalFunc);

            // Close modal when clicking outside
            window.addEventListener('click', function(e) {
                if (e.target == modal) {
                    closeModalFunc();
                }
            });

            // Close modal with ESC key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.style.display === 'flex') {
                    closeModalFunc();
                }
            });
        });
    </script>

    <script>
        function showEditTestimonialModal(id, description, rating) {
            const form = document.getElementById('editTestimonialForm');
            form.action = `/testimonial/${id}`; // <- ubah action di sini
            document.getElementById('editTestimonialId').value = id;
            document.getElementById('editTestimonialDescription').value = description;
            document.getElementById('editTestimonialRating').value = rating;
            const modal = new bootstrap.Modal(document.getElementById('editTestimonialModal'));
            modal.show();
        }
    </script>

</body>

</html>