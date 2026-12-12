<section class="form-panel mt-3">
    <h2>Đổi mật khẩu</h2>
    <form action="{{ route('profile.password.update') }}" method="post" class="d-grid gap-3">
        @csrf @method('PATCH')
        <div><label class="form-label" for="current-password">Mật khẩu hiện tại</label><input class="form-control" id="current-password" name="current_password" type="password" autocomplete="current-password" required></div>
        <div><label class="form-label" for="new-password">Mật khẩu mới</label><input class="form-control" id="new-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></div>
        <div><label class="form-label" for="new-password-confirmation">Nhập lại mật khẩu mới</label><input class="form-control" id="new-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></div>
        <div><button class="btn btn-shop" type="submit">Đổi mật khẩu</button></div>
    </form>
</section>
