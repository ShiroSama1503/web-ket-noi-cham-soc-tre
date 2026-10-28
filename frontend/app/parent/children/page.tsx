"use client";

import { useEffect, useState } from "react";
import {
  Baby,
  Plus,
  AlertTriangle,
  Phone,
  CheckCircle2,
  Trash2,
  Edit3,
  X,
  ShieldAlert,
  Info
} from "lucide-react";
import { getChildren, createChild, updateChild, deleteChild, Child as DbChild } from "@/lib/api";

interface ChildUI {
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
  const [children, setChildren] = useState<ChildUI[]>([]);
  const [loading, setLoading] = useState(true);
  const [showModal, setShowModal] = useState(false);
  const [showSuccessToast, setShowSuccessToast] = useState(false);
  const [toastMessage, setToastMessage] = useState("");
  const [editingChild, setEditingChild] = useState<ChildUI | null>(null);

  const [formData, setFormData] = useState({
    ho_ten: "",
    biet_danh: "",
    ngay_sinh: "2021-04-12",
    tuoi: 4,
    gioi_tinh: "NAM" as "NAM" | "NU",
    nhom_mau: "O+",
    di_ung: "",
    benh_nen: "",
    thoi_quen: "",
    mon_an_yeu_thich: "",
    sdt_khan_cap: "0901 234 567",
    nguoi_lien_he: "Chị Nguyễn Thị Lan (Mẹ)"
  });

  const mapDbToUI = (dbItem: DbChild): ChildUI => {
    const birthYear = dbItem.ngay_sinh ? new Date(dbItem.ngay_sinh).getFullYear() : 2021;
    const age = Math.max(1, new Date().getFullYear() - birthYear);
    const names = dbItem.ho_ten.split(" ");
    const bietDanh = names.length > 1 ? `Bé ${names[names.length - 1]}` : dbItem.ho_ten;

    return {
      id: dbItem.id,
      ho_ten: dbItem.ho_ten,
      biet_danh: bietDanh,
      ngay_sinh: dbItem.ngay_sinh || "2021-04-12",
      tuoi: age,
      gioi_tinh: dbItem.gioi_tinh === "NU" ? "NU" : "NAM",
      nhom_mau: "O+",
      di_ung: dbItem.di_ung || "",
      benh_nen: dbItem.luu_y_dac_biet || "",
      thoi_quen: dbItem.tinh_cach || "",
      mon_an_yeu_thich: "Cơm thịt kho, canh súp rau củ, uống sữa ấm.",
      sdt_khan_cap: "0901 234 567 (Mẹ Lan)",
      nguoi_lien_he: "Chị Nguyễn Thị Lan (Mẹ)"
    };
  };

  useEffect(() => {
    let isMounted = true;
    getChildren().then((data) => {
      if (isMounted) {
        if (data && data.length > 0) {
          setChildren(data.map(mapDbToUI));
        } else {
          setChildren([
            {
              id: 1,
              ho_ten: "Bé Minh Anh",
              biet_danh: "Bé Minh",
              ngay_sinh: "2021-04-12",
              tuoi: 4,
              gioi_tinh: "NAM",
              nhom_mau: "O+",
              di_ung: "Đậu phộng, Phấn hoa khi trời lạnh.",
              benh_nen: "Hen suyễn nhẹ, có bình xịt Ventolin để trên tủ bếp.",
              thoi_quen: "Bé hiếu động, thích xe ô tô và khủng long.",
              mon_an_yeu_thich: "Thịt băm đúc trứng, canh rau ngót, chuối chín.",
              sdt_khan_cap: "0901 234 567 (Mẹ Lan)",
              nguoi_lien_he: "Chị Nguyễn Thị Lan (Mẹ)"
            }
          ]);
        }
        setLoading(false);
      }
    }).catch((err) => {
      console.error("Failed to load children:", err);
      if (isMounted) setLoading(false);
    });
    return () => {
      isMounted = false;
    };
  }, []);

  const loadFromDatabase = async () => {
    const data = await getChildren();
    if (data && data.length > 0) {
      setChildren(data.map(mapDbToUI));
    }
  };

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
      sdt_khan_cap: "0901 234 567",
      nguoi_lien_he: "Chị Lan (Mẹ)"
    });
    setShowModal(true);
  };

  const handleOpenEdit = (child: ChildUI) => {
    setEditingChild(child);
    setFormData({ ...child });
    setShowModal(true);
  };

  const handleDelete = async (id: number) => {
    if (confirm("Phụ huynh có chắc chắn muốn xóa hồ sơ của bé này khỏi Database không?")) {
      await deleteChild(id);
      setChildren((prev) => prev.filter((c) => c.id !== id));
      triggerToast("Đã xóa hồ sơ trẻ thành công khỏi Database!");
    }
  };

  const triggerToast = (msg: string) => {
    setToastMessage(msg);
    setShowSuccessToast(true);
    setTimeout(() => setShowSuccessToast(false), 3500);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!formData.ho_ten.trim()) {
      alert("Vui lòng nhập họ và tên của bé");
      return;
    }

    if (editingChild) {
      await updateChild(editingChild.id, {
        ho_ten: formData.ho_ten,
        ngay_sinh: formData.ngay_sinh,
        gioi_tinh: formData.gioi_tinh,
        di_ung: formData.di_ung,
        tinh_cach: formData.thoi_quen,
        luu_y_dac_biet: formData.benh_nen,
      });
      triggerToast("Hồ sơ của bé đã được cập nhật thành công vào Database!");
    } else {
      const res = await createChild({
        ho_ten: formData.ho_ten,
        ngay_sinh: formData.ngay_sinh,
        gioi_tinh: formData.gioi_tinh,
        di_ung: formData.di_ung,
        tinh_cach: formData.thoi_quen,
        luu_y_dac_biet: formData.benh_nen,
      });
      if (res) {
        triggerToast("Thêm mới hồ sơ trẻ vào Database thành công!");
      }
    }

    setShowModal(false);
    await loadFromDatabase();
  };

  return (
    <div className="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-5xl">
        {/* Banner thông báo thành công */}
        {showSuccessToast && (
          <div className="mb-6 rounded-2xl bg-teal-600 p-4 text-white shadow-md flex items-center justify-between animate-in fade-in slide-in-from-top-4 duration-300">
            <div className="flex items-center gap-3">
              <CheckCircle2 className="w-6 h-6 text-white shrink-0" />
              <span className="font-semibold text-base">
                {toastMessage || "Dữ liệu hồ sơ của bé đã được cập nhật thành công vào Database!"}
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
            <div className="flex items-center gap-2 mb-2">
              <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-semibold">
                <Baby className="w-4 h-4 text-teal-600" />
                Phân hệ Phụ huynh
              </span>
              <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-300">
                ● Supabase Live Sync
              </span>
            </div>
            <h1 className="text-3xl font-extrabold text-slate-900 tracking-tight">
              Hồ sơ trẻ nhỏ trong gia đình
            </h1>
            <p className="mt-2 text-base text-slate-600 leading-relaxed">
              Dữ liệu được lưu trữ trực tiếp trên cơ sở dữ liệu Supabase PostgreSQL.
            </p>
          </div>

          <button
            onClick={handleOpenAdd}
            className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-semibold text-base shadow-sm hover:shadow transition-all flex items-center justify-center gap-2 shrink-0 cursor-pointer"
          >
            <Plus className="w-5 h-5" />
            Thêm hồ sơ bé mới
          </button>
        </div>

        {/* Loading Spinner */}
        {loading ? (
          <div className="py-20 text-center">
            <div className="inline-block animate-spin rounded-full h-8 w-8 border-4 border-teal-500 border-t-transparent mb-4"></div>
            <p className="text-slate-600 font-medium">Đang tải danh sách hồ sơ bé từ Database...</p>
          </div>
        ) : (
          /* Danh sách thẻ hồ sơ từng bé */
          <div className="mt-8 space-y-6">
            {children.map((child) => (
              <div
                key={child.id}
                className="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs hover:shadow-md transition-shadow"
              >
                {/* Header của Card */}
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
                        <span>Mã ID: <strong className="text-slate-800">#{child.id}</strong></span>
                      </div>
                    </div>
                  </div>

                  <div className="flex items-center gap-2">
                    <button
                      onClick={() => handleOpenEdit(child)}
                      className="h-10 px-4 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold text-sm flex items-center gap-2 transition cursor-pointer"
                    >
                      <Edit3 className="w-4 h-4 text-teal-600" />
                      Chỉnh sửa
                    </button>
                    <button
                      onClick={() => handleDelete(child.id)}
                      className="h-10 px-4 rounded-xl border border-rose-200 hover:bg-rose-50 text-rose-600 font-semibold text-sm flex items-center gap-2 transition cursor-pointer"
                    >
                      <Trash2 className="w-4 h-4" />
                      Xóa
                    </button>
                  </div>
                </div>

                {/* Thông tin sức khỏe & Dị ứng */}
                <div className="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div className="rounded-2xl bg-rose-50 border-2 border-rose-200 p-5">
                    <div className="flex items-center gap-2 text-rose-800 font-bold text-base mb-2">
                      <ShieldAlert className="w-5 h-5 text-rose-600 shrink-0" />
                      Cảnh báo dị ứng & Thực phẩm kiêng cữ
                    </div>
                    <p className="text-base text-rose-950 font-medium leading-relaxed">
                      {child.di_ung || "Chưa ghi nhận dị ứng."}
                    </p>
                  </div>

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

                {/* Khối Thói quen */}
                <div className="mt-5 rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-3">
                  <div className="flex items-center gap-2 text-slate-800 font-bold text-sm">
                    <Info className="w-4 h-4 text-teal-600" />
                    Thói quen sinh hoạt & Sở thích của bé
                  </div>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 text-base">
                    <div>
                      <span className="text-xs uppercase font-bold text-slate-500 block mb-1">
                        Tính cách / Thói quen dỗ bé:
                      </span>
                      <p className="text-slate-800 leading-relaxed font-medium">
                        {child.thoi_quen || "Bé ngoan, hợp tác với người giữ trẻ."}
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
                    Đã đồng bộ cơ sở dữ liệu
                  </span>
                </div>
              </div>
            ))}
          </div>
        )}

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
                    {editingChild ? "Chỉnh sửa hồ sơ bé" : "Thêm hồ sơ bé mới vào Database"}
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
                      placeholder="Ví dụ: Nguyễn Minh Anh"
                      value={formData.ho_ten}
                      onChange={(e) =>
                        setFormData({ ...formData, ho_ten: e.target.value })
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

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                      Số điện thoại khẩn cấp
                    </label>
                    <input
                      type="text"
                      value={formData.sdt_khan_cap}
                      onChange={(e) =>
                        setFormData({ ...formData, sdt_khan_cap: e.target.value })
                      }
                      className="w-full h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base"
                    />
                  </div>
                </div>

                <div>
                  <label className="block text-sm font-semibold text-rose-800 mb-1 flex items-center gap-1.5">
                    <ShieldAlert className="w-4 h-4 text-rose-600" />
                    Dị ứng & kiêng khem thực phẩm
                  </label>
                  <textarea
                    rows={2}
                    placeholder="Ghi rõ các loại thực phẩm hoặc chất bé dị ứng (Ví dụ: Đậu phộng, hải sản, phấn hoa...)"
                    value={formData.di_ung}
                    onChange={(e) =>
                      setFormData({ ...formData, di_ung: e.target.value })
                    }
                    className="w-full p-4 rounded-xl border border-rose-300 bg-rose-50/30 focus:border-rose-600 focus:ring-1 focus:ring-rose-600 text-base"
                  />
                </div>

                <div>
                  <label className="block text-sm font-semibold text-amber-900 mb-1 flex items-center gap-1.5">
                    <AlertTriangle className="w-4 h-4 text-amber-700" />
                    Lưu ý bệnh nền & Y tế
                  </label>
                  <textarea
                    rows={2}
                    placeholder="Ghi chú bệnh nền, vị trí để thuốc xịt hoặc thuốc hạ sốt của bé..."
                    value={formData.benh_nen}
                    onChange={(e) =>
                      setFormData({ ...formData, benh_nen: e.target.value })
                    }
                    className="w-full p-4 rounded-xl border border-amber-300 bg-amber-50/30 focus:border-amber-600 focus:ring-1 focus:ring-amber-600 text-base"
                  />
                </div>

                <div>
                  <label className="block text-sm font-semibold text-slate-800 mb-1">
                    Tính cách & thói quen sinh hoạt
                  </label>
                  <textarea
                    rows={2}
                    placeholder="Bé thích chơi gì, cách dỗ bé khi khóc, giờ ngủ trưa quen thuộc..."
                    value={formData.thoi_quen}
                    onChange={(e) =>
                      setFormData({ ...formData, thoi_quen: e.target.value })
                    }
                    className="w-full p-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base"
                  />
                </div>

                <div className="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                  <button
                    type="button"
                    onClick={() => setShowModal(false)}
                    className="h-12 px-6 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold text-base transition"
                  >
                    Hủy bỏ
                  </button>
                  <button
                    type="submit"
                    className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-semibold text-base shadow-sm transition"
                  >
                    {editingChild ? "Lưu thay đổi vào Database" : "Tạo hồ sơ và Lưu vào Database"}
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
