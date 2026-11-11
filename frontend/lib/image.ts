/**
 * Nén ảnh phía client trước khi upload (05 §7.6): cạnh dài ≤ `maxSide`, JPEG chất lượng `quality`.
 * Ảnh đã nhỏ hơn và nhẹ thì giữ nguyên.
 */
export async function compressImage(file: File, maxSide = 1600, quality = 0.82): Promise<File> {
  if (!file.type.startsWith("image/")) return file;
  let bmp: ImageBitmap;
  try {
    bmp = await createImageBitmap(file);
  } catch {
    return file;
  }
  const tiLe = Math.min(1, maxSide / Math.max(bmp.width, bmp.height));
  if (tiLe === 1 && file.size <= 1.5 * 1024 * 1024) {
    bmp.close();
    return file;
  }
  const canvas = document.createElement("canvas");
  canvas.width = Math.round(bmp.width * tiLe);
  canvas.height = Math.round(bmp.height * tiLe);
  canvas.getContext("2d")!.drawImage(bmp, 0, 0, canvas.width, canvas.height);
  bmp.close();
  const blob = await new Promise<Blob | null>((r) => canvas.toBlob(r, "image/jpeg", quality));
  if (!blob) return file;
  return new File([blob], file.name.replace(/\.\w+$/, "") + ".jpg", { type: "image/jpeg" });
}
