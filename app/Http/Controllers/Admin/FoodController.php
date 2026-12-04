<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFoodRequest;
use App\Http\Requests\UpdateFoodRequest;
use App\Models\Food;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FoodController extends Controller
{
    /**
     * Hiển thị danh sách, tìm kiếm và lọc thực phẩm.
     */
    public function index(Request $request)
    {
        // Khởi tạo truy vấn danh sách thực phẩm.
        $query = Food::query();

        // Tìm kiếm thực phẩm theo tên.
        if ($request->filled('keyword')) {
            $query->where('name', 'like', '%'.$request->keyword.'%');
        }

        // Lọc thực phẩm theo danh mục.
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Lọc theo trạng thái sử dụng.
        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }

        // Lấy danh sách thực phẩm và giữ lại điều kiện lọc khi phân trang.
        $foods = $query->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Lấy danh sách danh mục hiện có trong cơ sở dữ liệu.
        $categories = Food::select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        // Trả dữ liệu đến giao diện quản lý thực phẩm.
        return view('admin.foods.index', compact('foods', 'categories'));
    }

    /**
     * Hiển thị biểu mẫu thêm thực phẩm.
     */
    public function create()
    {
        // Trả về giao diện thêm thực phẩm.
        return view('admin.foods.create');
    }

    /**
     * Lưu thực phẩm mới vào cơ sở dữ liệu.
     */
    public function store(StoreFoodRequest $request)
    {
        // Lấy dữ liệu đã được kiểm tra hợp lệ.
        $data = $request->validated();

        // Lưu ảnh vào thư mục storage nếu người dùng có tải ảnh lên.
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('foods', 'public');
        }

        // Tạo thực phẩm mới trong cơ sở dữ liệu.
        Food::create($data);

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('admin.foods.index')
            ->with('success', 'Thêm thực phẩm thành công.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Hiển thị biểu mẫu chỉnh sửa thực phẩm.
     */
    public function edit(string $id)
    {
        // Tìm thực phẩm theo ID.
        $food = Food::findOrFail($id);

        // Trả thông tin thực phẩm đến giao diện chỉnh sửa.
        return view('admin.foods.edit', compact('food'));
    }

    /**
     * Cập nhật thông tin thực phẩm.
     */
    public function update(UpdateFoodRequest $request, string $id)
    {
        $food = Food::findOrFail($id);

        $data = $request->validated();
        $oldImage = $food->image;

        // Lưu ảnh mới nếu người dùng tải ảnh lên.
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')
                ->store('foods', 'public');
        }

        $food->update($data);

        // Xóa ảnh cũ sau khi cập nhật thành công.
        if (
            ! empty($data['image']) &&
            $oldImage &&
            str_starts_with($oldImage, 'foods/')
        ) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()
            ->route('admin.foods.index')
            ->with('success', 'Cập nhật thực phẩm thành công.');
    }

    /**
     * Ngừng sử dụng thực phẩm.
     */
    public function destroy(string $id)
    {
        $food = DB::transaction(function () use ($id): Food {
            $food = Food::query()->lockForUpdate()->findOrFail($id);

            if ($food->mealLogs()->exists()) {
                $food->update(['is_active' => false]);
            } else {
                $food->delete();
            }

            return $food;
        }, 3);

        if ($food->exists) {
            return redirect()
                ->route('admin.foods.index')
                ->with('success', 'Thực phẩm đã được ẩn vì đang được sử dụng trong nhật ký ăn uống.');
        }

        $image = $food->image;
        // Xóa ảnh tương ứng nếu là ảnh được lưu trong thư mục foods.
        if ($image && str_starts_with($image, 'foods/')) {
            Storage::disk('public')->delete($image);
        }

        return redirect()
            ->route('admin.foods.index')
            ->with('success', 'Xóa thực phẩm thành công.');
    }
}
