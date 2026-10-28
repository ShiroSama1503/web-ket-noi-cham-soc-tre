"use client";

import { useState } from "react";
import {
  Send,
  Image as ImageIcon,
  PhoneCall,
  Search,
  MoreVertical,
  Paperclip,
  Smile,
  ShieldCheck,
  CheckCheck
} from "lucide-react";

interface Message {
  id: number;
  sender: "PARENT" | "CAREGIVER";
  text: string;
  time: string;
  image?: string;
}

interface Conversation {
  id: number;
  caregiverName: string;
  avatar: string;
  role: string;
  lastMessage: string;
  lastTime: string;
  online: boolean;
  unreadCount: number;
}

export default function RealtimeChatPage() {
  const [conversations, setConversations] = useState<Conversation[]>([
    {
      id: 1,
      caregiverName: "Cô Thu Hà (Giáo viên mầm non)",
      avatar: "👩‍🏫",
      role: "Bảo mẫu của Bé Bắp",
      lastMessage: "Dạ vâng chị, em vừa cho bé ăn trưa xong rồi ạ!",
      lastTime: "11:50",
      online: true,
      unreadCount: 0
    },
    {
      id: 2,
      caregiverName: "Thầy Quân (HLV Bơi lội)",
      avatar: "👨‍🏫",
      role: "Gia sư thể chất",
      lastMessage: "Thứ Bảy tuần này 14h em qua đón bé đi bơi chị nhé.",
      lastTime: "Hôm qua",
      online: false,
      unreadCount: 2
    },
    {
      id: 3,
      caregiverName: "Cô Hoàng Yến (Dạy Đàn Piano)",
      avatar: "👩‍🎨",
      role: "Gia sư năng khiếu",
      lastMessage: "Bé đã thuộc bài Đàn gà con rồi chị nhé!",
      lastTime: "24/10",
      online: false,
      unreadCount: 0
    }
  ]);

  const [activeChat, setActiveChat] = useState<Conversation>(conversations[0]);
  const [messages, setMessages] = useState<Message[]>([
    {
      id: 1,
      sender: "CAREGIVER",
      text: "Em chào chị Hạnh ạ! Em đã có mặt tại nhà và đón bé Bắp vào bàn học rồi chị nhé.",
      time: "08:32"
    },
    {
      id: 2,
      sender: "PARENT",
      text: "Chào cô Hà! Hôm nay thời tiết hơi se lạnh, cô để ý nhắc bé mặc áo khoác mỏng nếu ra ngoài sân nhé.",
      time: "08:35"
    },
    {
      id: 3,
      sender: "CAREGIVER",
      text: "Dạ em nhớ rồi ạ. Bé đang hoàn thành bài tập toán tư duy rất ngoan, em có chụp ảnh gửi lên nhật ký rồi chị nhé.",
      time: "10:05"
    },
    {
      id: 4,
      sender: "PARENT",
      text: "Cảm ơn cô nhiều! Trưa nay cho bé ăn canh rau ngót với thịt đúc trứng, không cho bé ăn lạc/đậu phộng cô nhé.",
      time: "10:30"
    },
    {
      id: 5,
      sender: "CAREGIVER",
      text: "Dạ vâng chị, em kiểm tra kỹ thực đơn rồi ạ. Bé vừa ăn hết một bát tô cơm rất giỏi ạ!",
      time: "11:50"
    }
  ]);

  const [inputText, setInputText] = useState("");

  const handleSendMessage = (e: React.FormEvent) => {
    e.preventDefault();
    if (!inputText.trim()) return;

    const newMsg: Message = {
      id: Date.now(),
      sender: "PARENT",
      text: inputText,
      time: new Date().toLocaleTimeString("vi-VN", {
        hour: "2-digit",
        minute: "2-digit"
      })
    };

    setMessages([...messages, newMsg]);
    setInputText("");

    // Giả lập bảo mẫu trả lời sau 1.5s
    setTimeout(() => {
      const replyMsg: Message = {
        id: Date.now() + 1,
        sender: "CAREGIVER",
        text: "Dạ em đã nhận được tin nhắn dặn dò của chị ạ!",
        time: new Date().toLocaleTimeString("vi-VN", {
          hour: "2-digit",
          minute: "2-digit"
        })
      };
      setMessages((prev) => [...prev, replyMsg]);
    }, 1500);
  };

  return (
    <div className="min-h-screen bg-slate-50 py-6 px-4 sm:px-6 lg:px-8">
      <div className="mx-auto max-w-6xl h-[calc(100vh-140px)] min-h-[600px] rounded-3xl bg-white border border-slate-200 shadow-sm overflow-hidden flex flex-col md:flex-row">
        {/* CỘT TRÁI: DANH SÁCH CUỘC TRÒ CHUYỆN */}
        <div className="w-full md:w-80 lg:w-96 border-r border-slate-200 flex flex-col bg-slate-50/50 shrink-0">
          <div className="p-4 border-b border-slate-200">
            <h2 className="text-xl font-bold text-slate-900 mb-3">
              Tin nhắn & Trao đổi
            </h2>
            <div className="relative">
              <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
              <input
                type="text"
                placeholder="Tìm người giữ trẻ..."
                className="w-full h-10 pl-10 pr-4 rounded-xl border border-slate-300 bg-white text-sm focus:border-teal-600"
              />
            </div>
          </div>

          <div className="flex-1 overflow-y-auto divide-y divide-slate-100">
            {conversations.map((conv) => {
              const isSelected = activeChat.id === conv.id;
              return (
                <div
                  key={conv.id}
                  onClick={() => setActiveChat(conv)}
                  className={`p-4 flex items-start gap-3 cursor-pointer transition ${
                    isSelected
                      ? "bg-white border-l-4 border-teal-600 shadow-xs"
                      : "hover:bg-slate-100"
                  }`}
                >
                  <div className="relative w-12 h-12 rounded-2xl bg-teal-50 border border-teal-200 flex items-center justify-center text-2xl shrink-0">
                    {conv.avatar}
                    {conv.online && (
                      <span className="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-emerald-500 border-2 border-white ring-1 ring-emerald-500" />
                    )}
                  </div>

                  <div className="flex-1 min-w-0">
                    <div className="flex items-center justify-between">
                      <h3 className="font-bold text-sm text-slate-900 truncate">
                        {conv.caregiverName}
                      </h3>
                      <span className="text-xs text-slate-400 shrink-0">
                        {conv.lastTime}
                      </span>
                    </div>
                    <span className="text-xs text-teal-700 font-medium block">
                      {conv.role}
                    </span>
                    <p className="text-xs text-slate-500 truncate mt-1">
                      {conv.lastMessage}
                    </p>
                  </div>

                  {conv.unreadCount > 0 && (
                    <span className="w-5 h-5 rounded-full bg-orange-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">
                      {conv.unreadCount}
                    </span>
                  )}
                </div>
              );
            })}
          </div>
        </div>

        {/* CỘT PHẢI: KHUNG TRÒ CHUYỆN RỘNG RÃI */}
        <div className="flex-1 flex flex-col bg-white">
          {/* Header của đoạn chat */}
          <div className="h-18 px-6 border-b border-slate-200 flex items-center justify-between bg-white shrink-0">
            <div className="flex items-center gap-3">
              <div className="relative w-11 h-11 rounded-2xl bg-teal-50 border border-teal-200 flex items-center justify-center text-2xl">
                {activeChat.avatar}
                {activeChat.online && (
                  <span className="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-emerald-500 border-2 border-white" />
                )}
              </div>
              <div>
                <h3 className="font-bold text-base text-slate-900">
                  {activeChat.caregiverName}
                </h3>
                <span className="text-xs text-emerald-600 font-semibold flex items-center gap-1">
                  ● {activeChat.online ? "Đang trực tuyến" : "Ngoại tuyến"}
                </span>
              </div>
            </div>

            <div className="flex items-center gap-2">
              <a
                href="tel:0908123456"
                className="h-10 px-4 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs flex items-center gap-2 transition"
              >
                <PhoneCall className="w-4 h-4 text-teal-600" />
                Gọi điện thoại
              </a>
            </div>
          </div>

          {/* Vùng tin nhắn cuộn */}
          <div className="flex-1 p-6 overflow-y-auto space-y-4 bg-slate-50/40">
            <div className="text-center my-2">
              <span className="text-xs text-slate-400 bg-white px-3 py-1 rounded-full border border-slate-200 font-medium">
                Cuộc trò chuyện bảo mật mã hóa đầu cuối giữa Phụ huynh và Người giữ trẻ
              </span>
            </div>

            {messages.map((msg) => {
              const isMe = msg.sender === "PARENT";
              return (
                <div
                  key={msg.id}
                  className={`flex flex-col ${isMe ? "items-end" : "items-start"}`}
                >
                  <div
                    className={`max-w-md sm:max-w-lg p-4 rounded-2xl text-base leading-relaxed ${
                      isMe
                        ? "bg-teal-600 text-white rounded-br-xs shadow-xs font-medium"
                        : "bg-white border-2 border-slate-200 text-slate-800 rounded-bl-xs shadow-xs font-normal"
                    }`}
                  >
                    {msg.text}
                  </div>
                  <div className="flex items-center gap-1 mt-1 px-1">
                    <span className="text-[11px] text-slate-400 font-medium">
                      {msg.time}
                    </span>
                    {isMe && <CheckCheck className="w-3.5 h-3.5 text-teal-600" />}
                  </div>
                </div>
              );
            })}
          </div>

          {/* Ô nhập tin nhắn & Gửi ảnh đạt chuẩn h-12 */}
          <form
            onSubmit={handleSendMessage}
            className="p-4 border-t border-slate-200 bg-white flex items-center gap-2 shrink-0"
          >
            <button
              type="button"
              title="Đính kèm ảnh từ thư viện"
              className="w-12 h-12 rounded-xl border border-slate-300 hover:bg-slate-100 text-slate-600 flex items-center justify-center transition shrink-0"
            >
              <ImageIcon className="w-5 h-5 text-teal-600" />
            </button>

            <input
              type="text"
              placeholder="Nhập tin nhắn dặn dò bảo mẫu..."
              value={inputText}
              onChange={(e) => setInputText(e.target.value)}
              className="flex-1 h-12 px-4 rounded-xl border border-slate-300 focus:border-teal-600 focus:ring-1 focus:ring-teal-600 text-base"
            />

            <button
              type="submit"
              className="h-12 px-6 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-base shadow-xs transition flex items-center gap-2 shrink-0"
            >
              <Send className="w-4 h-4" />
              Gửi
            </button>
          </form>
        </div>
      </div>
    </div>
  );
}

