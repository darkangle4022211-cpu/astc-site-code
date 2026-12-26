const fs = require('fs');
const { execSync } = require('child_process');

const targetImg = 'C:/Users/9.CO/.gemini/antigravity-ide/brain/d688f5cc-746f-4012-b183-e87e4b12f3a2/scroll_5000px_eval_1788509990121.png';
execSync(`ffmpeg -y -i "${targetImg}" -vf scale=32:32 -pix_fmt rgb24 -f rawvideo scratch/target.raw`);
const targetRaw = fs.readFileSync('scratch/target.raw');

const files = fs.readdirSync('scratch').filter(f => f.endsWith('.jpg') && !f.includes('eval') && !f.includes('target'));
let results = [];
for (const f of files) {
  try {
    execSync(`ffmpeg -y -i "scratch/${f}" -vf scale=32:32 -pix_fmt rgb24 -f rawvideo scratch/t.raw 2>NUL`);
    const tRaw = fs.readFileSync('scratch/t.raw');
    let diff = 0;
    for (let i = 0; i < targetRaw.length; i++) {
      diff += Math.abs(targetRaw[i] - tRaw[i]);
    }
    results.push({ file: f, diff });
  } catch (e) {}
}
results.sort((a, b) => a.diff - b.diff);
console.log('MATCHES FOR 5000px screenshot:', results.slice(0, 5));
