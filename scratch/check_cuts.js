const { execSync } = require('child_process');

['dive1','dive2','dive3','dive4','dive5','dive6','conn1','conn2','conn3','conn4','conn5'].forEach(v => {
  try {
    const out = execSync(`ffmpeg -i site/public/video/${v}.mp4 -filter:v "select='gt(scene,0.4)',showinfo" -f null - 2>&1`).toString();
    const cuts = out.match(/pts_time:[0-9.]+/g);
    console.log(v, cuts ? cuts.length + ' cuts: ' + cuts.join(', ') : 'no cuts (single continuous shot)');
  } catch (e) {
    console.log(v, 'error');
  }
});
