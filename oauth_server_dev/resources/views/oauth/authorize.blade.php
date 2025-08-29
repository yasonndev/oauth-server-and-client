<!DOCTYPE html>
<html>
<head>
    <title>Authorize Application</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h4>Authorize Application</h4>
                </div>
                <div class="card-body">
                    <p>Привет, <strong>{{ $user->name }}</strong>!</p>
                    <p>Приложение <strong>{{ $client->name }}</strong> запрашивает доступ к вашему аккаунту.</p>

                    @if($scopes)
                        <p><strong>Разрешения:</strong> {{ $scopes }}</p>
                    @endif

                    <form method="POST" action="{{ url('/oauth/authorize') }}">
                        @csrf
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success">
                                Разрешить доступ
                            </button>
                            <a href="/" class="btn btn-secondary">
                                Отменить
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>