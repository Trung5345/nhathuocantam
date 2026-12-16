<div>
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    <div class="password-field">
        <input @class(['form-control', 'is-invalid' => $errors->has($name)]) id="{{ $id }}" name="{{ $name }}" type="password"
            autocomplete="{{ $autocomplete }}" @if ($autocomplete === 'new-password') minlength="8" maxlength="72" @endif
            @error($name) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror required>
        <button type="button" class="password-toggle" data-password-toggle="{{ $id }}" aria-label="Hiện mật khẩu" aria-controls="{{ $id }}" hidden>
            <i class="bi bi-eye" aria-hidden="true"></i>
        </button>
    </div>
    @error($name)<span class="form-field-error" id="{{ $id }}-error">{{ $message }}</span>@enderror
</div>
