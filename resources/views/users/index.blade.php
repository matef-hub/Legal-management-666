@extends('layouts/layoutMaster')

@section('title', 'المستخدمون والصلاحيات')

@section('content')
  <div class="row g-4">
    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <h4 class="card-title mb-0">المستخدمون</h4>
        </div>
        <div class="card-body">
          @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif
          @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
          @endif

          <div class="table-responsive">
            <table class="table table-bordered align-middle">
              <thead>
                <tr>
                  <th>الاسم</th>
                  <th>البريد الإلكتروني</th>
                  <th>الصلاحية</th>
                  <th>تاريخ الإنشاء</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($users as $user)
                  <tr>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>
                      <form action="{{ route('users.role', $user) }}" method="POST" class="d-flex gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="role" class="form-select form-select-sm" style="max-width: 160px">
                          <option value="admin" @selected($user->role === 'admin')>مدير</option>
                          <option value="editor" @selected($user->role === 'editor')>محرر</option>
                          <option value="viewer" @selected($user->role === 'viewer')>مشاهدة فقط</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-primary">حفظ</button>
                      </form>
                    </td>
                    <td>{{ $user->created_at?->format('Y-m-d') }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="text-center text-muted">لا يوجد مستخدمون بعد.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <h4 class="card-title mb-0">إضافة مستخدم</h4>
        </div>
        <div class="card-body">
          <form action="{{ route('users.store') }}" method="POST" class="row g-3">
            @csrf
            <div class="col-md-3">
              <label class="form-label">الاسم</label>
              <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">البريد الإلكتروني</label>
              <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
            </div>
            <div class="col-md-2">
              <label class="form-label">الصلاحية</label>
              <select name="role" class="form-select">
                <option value="viewer" @selected(old('role') === 'viewer')>مشاهدة فقط</option>
                <option value="editor" @selected(old('role') === 'editor')>محرر</option>
                <option value="admin" @selected(old('role') === 'admin')>مدير</option>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">كلمة المرور</label>
              <input type="text" name="password" class="form-control" required minlength="8">
            </div>
            <div class="col-md-2 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100">إضافة</button>
            </div>
          </form>

          @if ($errors->any())
            <div class="alert alert-danger mt-3 mb-0">
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection
