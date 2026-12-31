// Photo ko 256x256 square bana kar bhejte hain (bari file upload nahi hoti)
document.getElementById('file').addEventListener('change', (event) => {
  const file = event.target.files[0];
  if (!file) return;
  const image = new Image();
  image.onload = () => {
    const side = Math.min(image.width, image.height);
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 256;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, 256, 256);
    ctx.drawImage(image, (image.width - side) / 2, (image.height - side) / 2, side, side, 0, 0, 256, 256);
    const data = canvas.toDataURL('image/jpeg', 0.85);
    document.getElementById('photo').value = data;
    document.getElementById('preview').src = data;
    URL.revokeObjectURL(image.src);
  };
  image.src = URL.createObjectURL(file);
});
