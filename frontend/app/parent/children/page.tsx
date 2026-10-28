"use client";

import { useState } from "react";
import {
  Baby,
  Plus,
  AlertTriangle,
  Heart,
  Phone,
  Calendar,
  CheckCircle2,
  Trash2,
  Edit3,
  X,
  ShieldAlert,
  Info
} from "lucide-react";

interface Child {
  id: number;
  ho_ten: string;
  biet_danh: string;
  ngay_sinh: string;
  tuoi: number;
  gioi_tinh: "NAM" | "NU";
  nhom_mau: string;
  di_ung: string;
  benh_nen: string;
  thoi_quen: string;
  mon_an_yeu_thich: string;
  sdt_khan_cap: string;
  nguoi_lien_he: string;
}

export default function ChildrenProfilePage() {
  const [children, setChildren] = useState<Child[]>([
    {
      id: 1,
      ho_ten: "Nguyễn Gia Hưng",
      biet_danh: "Bé Bắp",
      ngay_sinh: "2021-06-15",
      tuoi: 5,
      gioi_tinh: "NAM",
      nhom_mau: "O+",
      di_ung: "Dị ứng lạc (đậu phộng) mức độ nặng, dị ứng phấn hoa khi trời lạnh.",
      benh_nen: "Hen suyễn nhẹ, cần mang theo ống xịt khi chạy nhảy nhiều.",
      thoi_quen: "Thích đọc truyện tranh trước khi ngủ trưa, không thích bị ép ăn nhanh.",
      mon_an_yeu_thich: "Trứng đúc thịt, canh rau ngót, chuối chín.",
      sdt_khan_cap: "0908 123 456 (Mẹ Hạnh)",
      nguoi_lien_he: "Trần Thị Hạnh (Mẹ)"
    },
    {
      id: 2,
      ho_ten: "Nguyễn Tuệ Mẫn",
      biet_danh: "Bé Nhím",
      ngay_sinh: "2024-02-10",
      tuoi: 2,
      gioi_tinh: "NU",
      nhom_mau: "A+",
      di_ung: "Không có tiền sử dị ứng thực phẩm.",
      benh_nen: "Dễ bị sốt mọc răng, cần chườm ấm khi nhiệt độ trên 38°C.",
      thoi_quen: "Rất quấn bảo mẫu, thích nghe nhạc thiếu nhi và xem sách tranh màu sắc.",
      mon_an_yeu_thich: "Cháo tôm bí đỏ, sữa chua ít đường.",
      sdt_khan_cap: "0912 987 654 (Bố Quân)",
      nguoi_lien_he: "Nguyễn Minh Quân (Bố)"
    }
  ]);

  const [showModal, setShowModal] = useState(false);
  const [showSuccessToast, setShowSuccessToast] = useState(false);
  const [editingChild, setEditingChild] = useState<Child | null>(null);

  const [formData, setFormData] = useState({
    ho_ten: "",
    biet_danh: "",
    ngay_sinh: "",
    tuoi: 3,
    gioi_tinh: "NAM" as "NAM" | "NU",
    nhom_mau: "O+",
    di_ung: "",
    benh_nen: "",
    thoi_quen: "",
    mon_an_yeu_thich: "",
    sdt_khan_cap: "",
    nguoi_lien_he: ""
  });

  const handleOpenAdd = () => {
    setEditingChild(null);
    setFormData({
      ho_ten: "",
      biet_danh: "",
      ngay_sinh: "2022-01-01",
      tuoi: 4,
      gioi_tinh: "NAM",
      nhom_mau: "O+",
      di_ung: "",
      benh_nen: "",
      thoi_quen: "",
      mon_an_yeu_thich: "",
      sdt_khan_cap: "",
      nguoi_lien_he: ""
    });
    setShowModal(true);
  };

  const handleOpenEdit = (child: Child) => {
    setEditingChild(child);
    setFormData({ ...child });
    setShowModal(true);
  };

  const handleDelete = (id: number) => {
    if (confirm("Phụ huynh có chắc chắn muốn xóa hồ sơ của bé này không?")) {
      setChildren(children.filter((c) => c.id !== id));
      triggerToast();
    }
  };

  const triggerToast = () => {
    setShowSuccessToast(true);
    setTimeout(() => setShowSuccessToast(false), 3500);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!formData.ho_ten.trim()) {
      alert("Vui lòng nhập họ và tên của bé");
      return;
    }

    if (editingChild) {
      setChildren(
        children.map((c) =>
          c.id === editingChild.id ? { ...formData, id: editingChild.id } : c
        )
      );
    } else {
      const newChild: Child = {
        ...formData,
        id: Date.now()
      };
      setChildren([...children, newChild]);
    }

    setShowModal(false);
    triggerToast();
  };

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-5xl">
        {/* Banner thông báo thành công chuẩn người lớn tuổi */}
        {showSuccessToast && (
          <div className="mb-6 rounded-2xl bg-teal-600 p-4 text-white shadow-md flex items-center justify-between animate-in fade-in slide-in-from-top-4 duration-300">
            <div className="flex items-center gap-3">
              <CheckCircle2 className="w-6 h-6 text-white shrink-0" />
              <span className="font-semibold text-base">
                Dữ liệu hồ sơ của bé đã được cập nhật thành công và đồng bộ tới hệ thống!
              </span>
            </div>
            <button
              onClick={() => setShowSuccessToast(false)}
              className="p-1 hover:bg-teal-700 rounded-lg"
            >
              <X className="w-5 h-5" />
            </button>
          </div>
        )}

        {/* Tiêu đề trang & Nút thêm bé mới */}
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-8 border-b border-slate-200">
          <div>
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-semibold mb-2">
              <Baby className="w-4 h-4 text-teal-600" />
              Phân hệ Phụ huynh
            </div>
            <h1 className="text-3xl font-extrabold text-slate-900 tracking-tight">
              Hồ sơ trẻ nhỏ trong gia đình
            </h1>
            <p className="mt-2 text-base text-slate-600 leading-relaxed">
              Khai báo chi tiết đặc điểm sức khỏe, dị ứng và thói quen để người giữ trẻ chăm sóc an toàn và chu đáo nhất.
            </p>
          </div>

          <button
            onClick={handleOpenAdd}
            className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-semibold text-base shadow-sm hover:shadow transition-all flex items-center justify-center gap-2 shrink-0"
          >
            <Plus className="w-5 h-5" />
            Thêm hồ sơ bé mới
          </button>
        </div>

        {/* Danh sách thẻ hồ sơ từng bé */}
        <div className="mt-8 space-y-6">
          {children.map((child) => (
            <div
              key={child.id}
              className="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs hover:shadow-md transition-shadow"
            >
              {/* Header của Card: Avatar, Tên, Tuổi & Nút sửa/xóa */}
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100">
                <div className="flex items-center gap-4">
                  <div className="w-16 h-16 rounded-2xl bg-teal-50 border-2 border-teal-200 flex items-center justify-center text-3xl font-bold text-teal-700 shrink-0 shadow-inner">
                    {child.gioi_tinh === "NAM" ? "👦" : "👧"}
                  </div>
                  <div>
                    <div className="flex items-center gap-3">
                      <h2 className="text-2xl font-bold text-slate-900">
                        {child.ho_ten}
                      </h2>
                      <span className="px-3 py-1 rounded-full bg-teal-100 text-teal-800 text-xs font-bold">
                        {child.biet_danh}
                      </span>
                    </div>
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-500 mt-1">
                      <span>Tuổi: <strong className="text-slate-800">{child.tuoi} tuổi</strong></span>
                      <span>•</span>
                      <span>Giới tính: <strong className="text-slate-800">{child.gioi_tinh === "NAM" ? "Bé trai" : "Bé gái"}</strong></span>
                      <span>•</span>
                      <span>Nhóm máu: <strong className="text-slate-800">{child.nhom_mau}</strong></span>
                    </div>
                  </div>
                </div>

                <div className="flex items-center gap-2">
                  <button
                    onClick={() => handleOpenEdit(child)}
                    className="h-10 px-4 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-sm flex items-center gap-2 transition"
                  >
                    <Edit3 className="w-4 h-4 text-teal-600" />
                    Chỉnh sửa
                  </button>
                  <button
                    onClick={() => handleDelete(child.id)}
                    className="h-10 px-4 rounded-xl border border-rose-200 hover:bg-rose-50 text-rose-600 font-semibold text-sm flex items-center gap-2 transition"
                  >
                    <Trash2 className="w-4 h-4" />
                    Xóa
                  </button>
                </div>
              </div>

              {/* Thông tin sức khỏe & Dị ứng (Đặc biệt làm nổi bật để bảo mẫu chú ý) */}
              <div className="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                {/* Khối Cảnh báo dị ứng */}
                <div className="rounded-2xl bg-rose-50 border-2 border-rose-200 p-5">
                  <div className="flex items-center gap-2 text-rose-800 font-bold text-base mb-2">
                    <ShieldAlert className="w-5 h-5 text-rose-600 shrink-0" />
                    Cảnh báo dị ứng & Thực phẩm kiêng cữ
                  </div>
                  <p className="text-base text-rose-950 font-medium leading-relaxed">
                    {child.di_ung || "Chưa ghi nhận dị ứng."}
                  </p>
                </div>

                {/* Khối Bệnh nền / Thuốc uống */}
                <div className="rounded-2xl bg-amber-50 border-2 border-amber-200 p-5">
                  <div className="flex items-center gap-2 text-amber-900 font-bold text-base mb-2">
                    <AlertTriangle className="w-5 h-5 text-amber-700 shrink-0" />
                    Lưu ý bệnh nền & Y tế
                  </div>
                  <p className="text-base text-amber-950 font-medium leading-relaxed">
                    {child.benh_nen || "Sức khỏe bình thường, không có bệnh nền."}
                  </p>
                </div>
              </div>

              {/* Khối Thói quen & Dỗ dành */}
              <div className="mt-5 rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-3">
                <div className="flex items-center gap-2 text-slate-800 font-bold text-sm">
                  <Info className="w-4 h-4 text-teal-600" />
                  Thói quen sinh hoạt & Sở thích của bé
                </div>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 text-base">
                  <div>
                    <span className="text-xs uppercase font-bold text-slate-500 block mb-1">
                      Thói quen / Cách dỗ bé:
                    </span>
                    <p className="text-slate-800 leading-relaxed font-medium">
                      {child.thoi_quen}
                    </p>
                  </div>
                  <div>
                    <span className="text-xs uppercase font-bold text-slate-500 block mb-1">
                      Món ăn bé thích:
                    </span>
                    <p className="text-slate-800 leading-relaxed font-medium">
                      {child.mon_an_yeu_thich}
                    </p>
                  </div>
                </div>
              </div>

              {/* Khối Liên hệ khẩn cấp */}
              <div className="mt-5 pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-start sm:items-center justify-between text-sm text-slate-600 gap-2">
                <div className="flex items-center gap-2">
                  <Phone className="w-4 h-4 text-teal-600" />
                  <span>Người liên hệ khẩn cấp:</span>
                  <strong className="text-slate-900">{child.sdt_khan_cap}</strong>
                </div>
                <span className="text-xs bg-slate-100 px-3 py-1 rounded-full text-slate-600">
                  Đã liên kết tài khoản phụ huynh
                </span>
              </div>
            </div>
          ))}
        </div>

        {/* Modal Thêm / Chỉnh sửa hồ sơ bé */}
        {showModal && (
          <div className="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
            <div className="relative w-full max-w-2xl rounded-3xl bg-white p-6 sm:p-8 shadow-2xl my-8">
              <div className="flex items-center justify-between pb-4 border-b border-slate-200">
                <div className="flex items-center gap-3">
                  <div className="w-10 h-10 rounded-xl bg-teal-50 flex items-center justify-center text-teal-700">
                    <Baby className="w-6 h-6" />
                  </div>
                  <h3 className="text-xl font-bold text-slate-900">
                    {editingChild ? "Chỉnh sửa hồ sơ bé" : "Thêm hồ sơ bé mới"}
                  </h3>
                </div>
                <button
                  type="button"
                  aria-label="Đóng cửa sổ"
                  onClick={() => setShowModal(false)}
                  className="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100"
                >
                  <X className="w-6 h-6" />
                </button>
              </div>

              <form onSubmit={handleSubmit} className="mt-6 space-y-5">
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label className="block text-sm font-semibold text-slate-800 mb-1">
                      Họ và tên của bé <span className="text-rose-500">*</span>
                    </label>
                    <input
                      type="text"
                      required
                      placeholder="Ví dụ: Nguyễn Gia Hưng"
                      value={formData.ho_ten}
                      onChange={(e) =>
                        setFormData({ ...formData, ho_ten: e.target.value })
                      }
                      className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base"
                    />
                  </div>

                  <div>
                    <label className="block text-sm font-semibold text-slate-800 mb-1">
                      Tên thường gọi / Biệt danh
                    </label>
                    <input
                      type="text"
                      placeholder="Ví dụ: Bé Bắp"
                      value={formData.biet_danh}
                      onChange={(e) =>
                        setFormData({ ...formData, biet_danh: e.target.value })
                      }
                      className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base"
                    />
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                  <div>
                    <label className="block text-sm font-semibold text-slate-800 mb-1">
                      Ngày sinh
                    </label>
                    <input
                      type="date"
                      value={formData.ngay_sinh}
                      onChange={(e) =>
                        setFormData({ ...formData, ngay_sinh: e.target.value })
                      }
                      className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base"
                    />
                  </div>

                  <div>
                    <label className="block text-sm font-semibold text-slate-800 mb-1">
                      Tuổi của bé
                    </label>
                    <input
                      type="number"
                      min={0}
                      max={16}
                      value={formData.tuoi}
                      onChange={(e) =>
                        setFormData({ ...formData, tuoi: Number(e.target.value) })
                      }
                      className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base"
                    />
                  </div>

                  <div>
                    <label className="block text-sm font-semibold text-slate-800 mb-1">
                      Giới tính
                    </label>
                    <select
                      value={formData.gioi_tinh}
                      onChange={(e) =>
                        setFormData({
                          ...formData,
                          gioi_tinh: e.target.value as "NAM" | "NU"
                        })
                      }
                      className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base bg-white"
                    >
                      <option value="NAM">Bé trai</option>
                      <option value="NU">Bé gái</option>
                    </select>
                  </div>
                </div>

                {/* Cảnh báo dị ứng */}
                <div>
                  <label className="block text-sm font-bold text-rose-800 mb-1 flex items-center gap-1.5">
                    <ShieldAlert className="w-4 h-4 text-rose-600" />
                    Cảnh báo dị ứng (Rất quan trọng)
                  </label>
                  <textarea
                    rows={2}
                    placeholder="Ví dụ: Dị ứng đậu phộng, hải sản, hải sản vỏ cứng, thuốc kháng sinh..."
                    value={formData.di_ung}
                    onChange={(e) =>
                      setFormData({ ...formData, di_ung: e.target.value })
                    }
                    className="w-full p-3 rounded-xl border-2 border-rose-200 focus:border-rose-600 focus:ring-0 text-base bg-rose-50/50"
                  />
                  <p className="text-xs text-slate-500 mt-1">
                    Ghi rõ mức độ dị ứng để người giữ trẻ tuyệt đối không cho bé dùng thực phẩm này.
                  </p>
                </div>

                {/* Bệnh nền / Lưu ý y tế */}
                <div>
                  <label className="block text-sm font-bold text-amber-800 mb-1 flex items-center gap-1.5">
                    <AlertTriangle className="w-4 h-4 text-amber-600" />
                    Bệnh nền hoặc lưu ý thuốc thang
                  </label>
                  <textarea
                    rows={2}
                    placeholder="Ví dụ: Hen suyễn nhẹ, viêm mũi dị ứng khi bật máy lạnh dưới 25 độ..."
                    value={formData.benh_nen}
                    onChange={(e) =>
                      setFormData({ ...formData, benh_nen: e.target.value })
                    }
                    className="w-full p-3 rounded-xl border-2 border-amber-200 focus:border-amber-600 focus:ring-0 text-base bg-amber-50/50"
                  />
                </div>

                {/* Thói quen */}
                <div>
                  <label className="block text-sm font-semibold text-slate-800 mb-1">
                    Thói quen sinh hoạt & Cách dỗ dành khi bé khóc
                  </label>
                  <textarea
                    rows={2}
                    placeholder="Ví dụ: Thích nghe nhạc không lời khi ngủ, thích bế dạo quanh sân..."
                    value={formData.thoi_quen}
                    onChange={(e) =>
                      setFormData({ ...formData, thoi_quen: e.target.value })
                    }
                    className="w-full p-3 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base"
                  />
                </div>

                {/* SĐT khẩn cấp */}
                <div>
                  <label className="block text-sm font-semibold text-slate-800 mb-1">
                    Số điện thoại liên hệ khẩn cấp
                  </label>
                  <input
                    type="text"
                    placeholder="Ví dụ: 0908 123 456 (Mẹ Hạnh)"
                    value={formData.sdt_khan_cap}
                    onChange={(e) =>
                      setFormData({ ...formData, sdt_khan_cap: e.target.value })
                    }
                    className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base"
                  />
                </div>

                <div className="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                  <button
                    type="button"
                    onClick={() => setShowModal(false)}
                    className="h-12 px-6 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-base transition"
                  >
                    Hủy bỏ
                  </button>
                  <button
                    type="submit"
                    className="h-12 px-8 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-sm hover:shadow transition"
                  >
                    {editingChild ? "Lưu thay đổi" : "Tạo hồ sơ bé"}
                  </button>
                </div>
              </form>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}

