"use client";

import { useState } from "react";
import Link from "next/link";
import {
  Star,
  ShieldCheck,
  CheckCircle2,
  ThumbsUp,
  Award
} from "lucide-react";

export default function ParentReviewPage() {
  const [safetyRating, setSafetyRating] = useState<number>(0);
  const [skillRating, setSkillRating] = useState<number>(0);
  const [attitudeRating, setAttitudeRating] = useState<number>(0);

  const [comment, setComment] = useState("");
  const [submitted, setSubmitted] = useState(false);

  const averageRating = (
    (safetyRating + skillRating + attitudeRating) /
    3
  ).toFixed(1);

  // Backend chưa có API đánh giá và đơn chưa thể chuyển sang COMPLETED,
  // nên form tạm thời bị khóa thay vì báo "đã ghi nhận" mà không lưu gì.
  const REVIEWS_ENABLED = false;

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!REVIEWS_ENABLED) return;
    setSubmitted(true);
  };

  return (
    <div className="min-h-screen bg-slate-50 py-10 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-3xl">
        {!submitted ? (
          <div className="rounded-3xl bg-white p-6 sm:p-10 border border-slate-200 shadow-sm space-y-8">
            {/* Header Form */}
            <div className="text-center pb-6 border-b border-slate-100">
              <div className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-bold mb-3 border border-amber-200">
                <Star className="w-4 h-4 fill-amber-500 text-amber-500" />
                Đánh giá chất lượng ca làm việc
              </div>
              <h1 className="text-3xl font-extrabold text-slate-900 tracking-tight">
                Phản Hồi Về Người Giữ Trẻ
              </h1>
              <p className="mt-2 text-base text-slate-600 max-w-lg mx-auto">
                Đánh giá của bạn giúp cộng đồng phụ huynh lựa chọn người giữ trẻ uy tín và giúp bảo mẫu không ngừng nâng cao chất lượng chăm sóc.
              </p>

              <p className="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                Tính năng đánh giá đang được hoàn thiện. Bạn sẽ gửi được đánh giá
                sau khi ca làm được xác nhận hoàn thành.
              </p>
            </div>

            <form onSubmit={handleSubmit} className="space-y-8">
              {/* 3 TIÊU CHÍ CHẤM ĐIỂM SAO TO 32px */}
              <div className="space-y-6">
                {/* Tiêu chí 1 */}
                <div className="p-5 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div>
                    <h4 className="font-bold text-slate-900 text-base flex items-center gap-2">
                      <ShieldCheck className="w-5 h-5 text-teal-600" />
                      1. Mức độ an toàn & Chu đáo
                    </h4>
                    <p className="text-xs text-slate-500 mt-1">
                      Tuân thủ an toàn, cẩn thận dị ứng thực phẩm, trông nom sát sao.
                    </p>
                  </div>

                  <div className="flex items-center gap-1.5">
                    {[1, 2, 3, 4, 5].map((star) => (
                      <button
                        key={star}
                        type="button"
                        onClick={() => setSafetyRating(star)}
                        className="p-1 hover:scale-110 transition-transform"
                      >
                        <Star
                          className={`w-8 h-8 ${
                            star <= safetyRating
                              ? "fill-amber-400 text-amber-400"
                              : "text-slate-300"
                          }`}
                        />
                      </button>
                    ))}
                    <span className="ml-2 font-black text-amber-600 text-lg w-6 text-center">
                      {safetyRating}
                    </span>
                  </div>
                </div>

                {/* Tiêu chí 2 */}
                <div className="p-5 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div>
                    <h4 className="font-bold text-slate-900 text-base flex items-center gap-2">
                      <Award className="w-5 h-5 text-teal-600" />
                      2. Kỹ năng chuyên môn & Hướng dẫn học tập
                    </h4>
                    <p className="text-xs text-slate-500 mt-1">
                      Kèm toán/tiếng Anh, dỗ dành khi bé khóc, rèn luyện nề nếp tự lập.
                    </p>
                  </div>

                  <div className="flex items-center gap-1.5">
                    {[1, 2, 3, 4, 5].map((star) => (
                      <button
                        key={star}
                        type="button"
                        onClick={() => setSkillRating(star)}
                        className="p-1 hover:scale-110 transition-transform"
                      >
                        <Star
                          className={`w-8 h-8 ${
                            star <= skillRating
                              ? "fill-amber-400 text-amber-400"
                              : "text-slate-300"
                          }`}
                        />
                      </button>
                    ))}
                    <span className="ml-2 font-black text-amber-600 text-lg w-6 text-center">
                      {skillRating}
                    </span>
                  </div>
                </div>

                {/* Tiêu chí 3 */}
                <div className="p-5 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div>
                    <h4 className="font-bold text-slate-900 text-base flex items-center gap-2">
                      <ThumbsUp className="w-5 h-5 text-teal-600" />
                      3. Thái độ & Đúng giờ
                    </h4>
                    <p className="text-xs text-slate-500 mt-1">
                      Đến đúng giờ hẹn, lịch thiệp, cập nhật nhật ký đều đặn cho phụ huynh.
                    </p>
                  </div>

                  <div className="flex items-center gap-1.5">
                    {[1, 2, 3, 4, 5].map((star) => (
                      <button
                        key={star}
                        type="button"
                        onClick={() => setAttitudeRating(star)}
                        className="p-1 hover:scale-110 transition-transform"
                      >
                        <Star
                          className={`w-8 h-8 ${
                            star <= attitudeRating
                              ? "fill-amber-400 text-amber-400"
                              : "text-slate-300"
                          }`}
                        />
                      </button>
                    ))}
                    <span className="ml-2 font-black text-amber-600 text-lg w-6 text-center">
                      {attitudeRating}
                    </span>
                  </div>
                </div>
              </div>

              {/* Ô nhập nhận xét có gợi ý câu hỏi */}
              <div className="space-y-2">
                <label className="block text-base font-bold text-slate-900">
                  Nhận xét chi tiết về người giữ trẻ
                </label>
                <p className="text-xs text-slate-500">
                  Gợi ý: Cô có hòa đồng với bé không? Điểm bạn hài lòng nhất và mong muốn bảo mẫu phát huy là gì?
                </p>
                <textarea
                  rows={4}
                  required
                  placeholder="Chia sẻ trải nghiệm thực tế của bạn..."
                  value={comment}
                  onChange={(e) => setComment(e.target.value)}
                  className="w-full p-4 rounded-2xl border border-slate-300 focus:border-teal-600 text-base leading-relaxed"
                />
              </div>

              {/* Điểm tổng hợp & Nút gửi */}
              <div className="pt-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div className="flex items-center gap-2">
                  <span className="text-sm text-slate-600">Đánh giá chung:</span>
                  <span className="text-2xl font-black text-amber-500">
                    {averageRating} / 5.0 ★
                  </span>
                </div>

                <button
                  type="submit"
                  disabled={!REVIEWS_ENABLED}
                  title={REVIEWS_ENABLED ? undefined : "Tính năng đánh giá chưa sẵn sàng"}
                  className="w-full sm:w-auto h-12 px-8 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-sm hover:shadow transition flex items-center justify-center gap-2 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-teal-600"
                >
                  <CheckCircle2 className="w-5 h-5" />
                  Gửi Đánh Giá Ngay
                </button>
              </div>
            </form>
          </div>
        ) : (
          /* MÀN HÌNH CẢM ƠN SAU KHI ĐÁNH GIÁ */
          <div className="rounded-3xl bg-white p-8 sm:p-12 border border-slate-200 text-center shadow-lg space-y-5 animate-in zoom-in-95 duration-300">
            <div className="w-20 h-20 rounded-full bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center text-4xl shadow-inner">
              ⭐
            </div>
            <h2 className="text-3xl font-extrabold text-slate-900">
              Cảm Ơn Đánh Giá Của Bạn!
            </h2>
            <p className="max-w-md mx-auto text-base text-slate-600 leading-relaxed">
              Phản hồi của bạn đã được ghi nhận vào hồ sơ công khai của người giữ trẻ.
            </p>

            <div className="pt-4 flex flex-col sm:flex-row gap-3 justify-center">
              <Link
                href="/parent/search"
                className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-sm transition flex items-center justify-center"
              >
                Tiếp Tục Tìm Kiếm Bảo Mẫu
              </Link>
              <Link
                href="/parent/children"
                className="h-12 px-6 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-base transition flex items-center justify-center"
              >
                Về Hồ Sơ Trẻ Nhỏ
              </Link>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
