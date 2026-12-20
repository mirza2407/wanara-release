@foreach($kolom as $data)
    @php([$nama, $label, $tipe, $isian] = $data)
    <div>
        <label for="{{ $nama }}">{{ $label }}</label>
        <input required id="{{ $nama }}" name="{{ $nama }}" type="{{ $tipe }}" autocomplete="{{ $isian }}"
            @if($tipe !== 'password') value="{{ is_string(old($nama)) ? old($nama) : '' }}" @endif
            @if(isset($data[4])) maxlength="{{ $data[4] }}" @endif
            @if($isian === 'new-password') minlength="6" @endif
            @if($errors->has($nama)) aria-invalid="true" aria-describedby="galat-{{ $nama }}" @endif
            @if(($errors->keys()[0] ?? null) === $nama) autofocus @endif>
        @error($nama)<p id="galat-{{ $nama }}" role="alert">{{ $message }}</p>@enderror
    </div>
@endforeach
