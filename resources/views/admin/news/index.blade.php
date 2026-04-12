@extends('layouts.admin')

@section('title', 'Tin tức')

@section('content')
    <h1>Tin tức &amp; khuyến mãi</h1>

    @if(!empty($needsMigrate))
        <div class="flash-err" style="margin-bottom:16px;">
            Chưa có bảng <code>tin_tuc</code>. Trong thư mục dự án chạy: <code>php artisan migrate</code>
        </div>
    @endif

    <p>
        <a href="{{ route('admin.news.create') }}" class="btn btn-primary">Đăng bài mới</a>
    </p>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tiêu đề</th>
                    <th>Ngày đăng</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($articles as $a)
                    <tr>
                        <td>{{ $a->id }}</td>
                        <td>{{ $a->tieu_de }}</td>
                        <td>{{ $a->created_at ?? '—' }}</td>
                        <td class="row-actions">
                            <a href="{{ route('admin.news.edit', $a->id) }}" class="btn btn-outline">Sửa</a>
                            <form method="post" action="{{ route('admin.news.destroy', $a->id) }}" style="display:inline;" onsubmit="return confirm('Xóa bài này?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger">Xóa</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="color:#94a3b8;">Chưa có bài tin.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
