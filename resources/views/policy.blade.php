@extends('shared.layout')
@section('content')
    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card bg-dark text-light p-4 shadow-sm legal-text">
                    {!! $policy !!}
                </div>
            </div>
        </div>
    </div>
@endsection
