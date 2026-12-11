<x-errors.standalone code="500" title="Something went wrong" message="Sorry, that's on us. Please try again in a moment. If it keeps happening, let us know.">
    <a href="{{ url()->current() }}" class="btn-primary"><i class="fa-solid fa-rotate-right"></i>Try again</a>
    <a href="{{ url('/') }}" class="btn-secondary">Back to home</a>
</x-errors.standalone>
