const fs = require('fs');
const { execSync } = require('child_process');

const userImg = 'C:/Users/9.CO/.gemini/antigravity-ide/brain/d688f5cc-746f-4012-b183-e87e4b12f3a2/.user_uploaded/media_1788508141284.png';
execSync(`ffmpeg -y -i "${userImg}" -vf scale=32:32 -pix_fmt rgb24 -f rawvideo scratch/user.raw`);
const userRaw = fs.readFileSync('scratch/user.raw');

const files = fs.readdirSync('scratch').filter(f => f.endsWith('.jpg'));
let results = [];
for (const f of files) {
  try {
    execSync(`ffmpeg -y -i "scratch/${f}" -vf scale=32:32 -pix_fmt rgb24 -f rawvideo scratch/test.raw 2>NUL`);
    const testRaw = fs.readFileSync('scratch/test.raw');
    let diff = 0;
    for (let i = 0; i < userRaw.length; i++) {
      diff += Math.abs(userRaw[i] - testRaw[i]);
    }
    results.push({ file: f, diff });
  } catch (e) {}
}
results.sort((a, b) => a.diff - b.diff);
console.log('TOP 5 MATCHES:', results.slice(0, 5));
