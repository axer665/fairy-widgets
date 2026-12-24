// Run from fairy-widgets with node tools/landing.mjs after npm ci --prefix tools.
import sharp from "sharp";
import { existsSync } from "node:fs";

const source = "design/landing", publicDir = "fe-client/public/landing";
const side = 1536, anchor = [768,576];
const sheetIds = {
  b1:[1,2], b2:[3,4], b3a:[5], b3b:[6], b3c:[7], b4:[null,9], b4a:[8], b5:[10,11],
  w1:[1,2,3,4], w2:[5,6,7,8], w3:[9,10,11,12],
  w4:[13,14,15,16], w5:[17,18,19,20]
};
// Normalized attachment coordinates within each trimmed silhouette.
const pivots = {
  b8:[.49,.24], b9:[.51,.24],
  w1:[.5,.63], w2:[.5,.49], w3:[.5,.72], w4:[.5,.55],
  w5:[.5,.60], w6:[.5,.56], w7:[.5,.57], w8:[.5,.46],
  w9:[.5,.55], w10:[.5,.49], w11:[.5,.33], w12:[.5,.59],
  w13:[.5,.52], w14:[.5,.60], w15:[.5,.62], w16:[.5,.53],
  w17:[.5,.55], w18:[.5,.56], w19:[.5,.58], w20:[.5,.60]
};
const blank = () => sharp({create:{width:side,height:side,channels:4,background:"#00000000"}});

// Pick an empty pixel column/row within the gutter, allowing for uneven placement.
function split(alpha, w, h, count, vertical, start=0, end=h) {
  const size=vertical?w:h, cuts=[0];
  for(let n=1;n<count;n++){
    const mid=Math.round(n*size/count);
    let best=Infinity, cut=mid;
    for(let i=mid-Math.floor(size*.1);i<=mid+size*.1;i++){
      let weight=0;
      for(let j=start;j<end;j++) weight+=alpha[vertical?j*w+i:i*w+j];
      const score=weight+Math.abs(i-mid)*.1;
      if(score<best){ best=score; cut=i; }
    }
    if(best>150) console.warn("Check gutter",cut,best);
    cuts.push(cut);
  }
  return [...cuts,size];
}
for(const [sheet,ids] of Object.entries(sheetIds)){
  if(process.argv[2] && process.argv[2]!==sheet) continue;
  const path=source+"/masters/"+sheet+".png";
  if(!existsSync(path)) continue;
  const body=sheet.startsWith("b"), limit=body?7:14;
  const {width:w,height:h,hasAlpha}=await sharp(path).metadata();
  if(!hasAlpha) throw Error(path+" needs alpha");
  const alpha=await sharp(path).extractChannel("alpha").raw().toBuffer();
  const ys=split(alpha,w,h,body?1:2,false,0,w);
  const cols=body?ids.length:2;
  for(const [i,id] of ids.entries()){
    if(id===null) continue;
    const row=Math.floor(i/cols), col=i%cols;
    const top=ys[row], bottom=ys[row+1];
    const xs=split(alpha,w,h,cols,true,top,bottom);
    let l=w,r=0,t=h,b=0;
    // The hem of the emerald gown crosses the vertical gutter below the hands.
    const cut = y => y>920 ? 445 : 522;
    const inside = (x,y) => sheet==="b4" ? (col===0 ? x<cut(y) : x>=cut(y)) : x>=xs[col] && x<xs[col+1];
    for(let y=top;y<bottom;y++) for(let x=0;x<w;x++){
      if(!inside(x,y)) continue;
      if(alpha[y*w+x]<20) continue;
      l=Math.min(l,x);r=Math.max(r,x);t=Math.min(t,y);b=Math.max(b,y);
    }
    const width=r-l+1,height=b-t+1;
    const key=(body?"body-":"wings-")+(id>limit?"perfect-"+(id-limit):"normal-"+id);
    const [u,v]=pivots[(body?"b":"w")+id]??[.5,body ? .235 : .55];
    const scale=Math.min(body?1210/height:1420/width,744/(width*Math.max(u,1-u)),550/(height*v),926/(height*(1-v)));
    const fw=Math.round(width*scale),fh=Math.round(height*scale);
    const pixels=await sharp(path).extract({left:l,top:t,width,height}).raw().toBuffer();
    if(sheet==="b4") for(let y=0;y<height;y++) for(let x=0;x<width;x++){
      if(!inside(x+l,y+t)) pixels[4*(y*width+x)+3]=0;
    }
    const input=await sharp(pixels,{raw:{width,height,channels:4}}).resize(fw,fh,{fit:"fill"}).png().toBuffer();
    const left=anchor[0]-Math.round(u*fw), y=anchor[1]-Math.round(v*fh);
    const png=await blank().composite([{input,left,top:y}]).png().toBuffer();
    await sharp(png).toFile(source+"/layers/"+key+".png");
    await sharp(png).resize(body?1280:1024).webp({quality:90}).toFile(publicDir+"/"+key+".webp");
    const thumb=body?sharp(png).extract({left:552,top:238,width:432,height:432}):sharp(png);
    await thumb.resize(160).webp({quality:85}).toFile(publicDir+"/"+key+"-thumb.webp");
    console.log(sheet,key,width,height,fw,fh);
  }
}
