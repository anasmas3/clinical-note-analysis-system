{{-- The first validation error, at the top of a form page. --}}
@if ($errors->any())
    <div class="alert alert-error" role="alert"><div class="alert-content">{{ $errors->first() }}</div></div>
@endif
