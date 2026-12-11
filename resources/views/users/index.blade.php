@extends('layouts/layoutMaster')

@section('title', 'المستخدمون والصلاحيات')

@section('content')
  <div class="row g-4">
    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <h4 class="card-title mb-0">إضافة مستخدم</h4>
        </div>
        <div class="card-body">
          @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif
          @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
          @endif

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
            <div class="col-md-3">
              <label class="form-label">كلمة المرور</label>
              <input type="text" name="password" class="form-control" required minlength="8">
            </div>
            <div class="col-md-3 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100">إضافة</button>
            </div>
          </form>

          <p class="text-muted mt-3 mb-0">
            المستخدم الجديد بيتضاف من غير أي صلاحية: مش هيشوف ولا يضيف حاجة لحد ما تحدد صلاحياته من تحت.
          </p>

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

    @foreach ($users as $user)
      <div class="col-12">
        <div class="card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <div>
              <strong>{{ $user->name }}</strong>
              <span class="text-muted ms-2">{{ $user->email }}</span>
              @if ($user->is_admin)
                <span class="badge bg-label-primary ms-2">مدير</span>
              @endif
            </div>
            <small class="text-muted">{{ $user->created_at?->format('Y-m-d') }}</small>
          </div>
          <div class="card-body">
            <form action="{{ route('users.permissions', $user) }}" method="POST">
              @csrf
              @method('PATCH')

              <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input" name="is_admin" value="1"
                  id="admin-{{ $user->id }}" @checked($user->is_admin)>
                <label class="form-check-label" for="admin-{{ $user->id }}">
                  مدير: كل الصلاحيات + إدارة المستخدمين
                </label>
              </div>

              <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-3">
                  <thead>
                    <tr>
                      <th>الوحدة</th>
                      @foreach ($actions as $actionLabel)
                        <th class="text-center">{{ $actionLabel }}</th>
                      @endforeach
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($modules as $moduleKey => $moduleLabel)
                      <tr>
                        <td>{{ $moduleLabel }}</td>
                        @foreach ($actions as $actionKey => $actionLabel)
                          <td class="text-center">
                            <input type="checkbox" class="form-check-input"
                              name="permissions[{{ $moduleKey }}][{{ $actionKey }}]" value="1"
                              id="p-{{ $user->id }}-{{ $moduleKey }}-{{ $actionKey }}"
                              @checked((bool) data_get($user->permissions, $moduleKey . '.' . $actionKey, false))>
                          </td>
                        @endforeach
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>

              <div class="mb-3">
                <label class="form-label">السجلات اللي يشوفها</label>
                <div class="d-flex flex-wrap gap-4">
                  @foreach ($scopes as $scopeKey => $scopeLabel)
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="records_scope"
                        value="{{ $scopeKey }}" id="s-{{ $user->id }}-{{ $scopeKey }}"
                        @checked(($user->records_scope ?: 'none') === $scopeKey)>
                      <label class="form-check-label" for="s-{{ $user->id }}-{{ $scopeKey }}">
                        {{ $scopeLabel }}
                      </label>
                    </div>
                  @endforeach
                </div>
              </div>

              <button type="submit" class="btn btn-primary btn-sm">حفظ صلاحيات {{ $user->name }}</button>
            </form>
          </div>
        </div>
      </div>
    @endforeach
  </div>
@endsection
