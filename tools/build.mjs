import sharp from "sharp";
import { mkdirSync } from "node:fs";
import { fileURLToPath } from "node:url";
process.chdir(fileURLToPath(new URL("../", import.meta.url)));
const out = "backend/public/widget/fairies";
mkdirSync(out, { recursive: true });

// Separate each silhouette from the matte, excluding nearby silhouettes.
async function parts(file, gray = false) {
  const {data, info:{width:w,height:h}} = await sharp("sources/"+file+".png").ensureAlpha().raw().toBuffer({resolveWithObject:true});
  const mask = new Uint8Array(w*h), queue = new Int32Array(w*h);
  for(let i=0;i<mask.length;i++){
    const [r,g,b] = [data[i*4],data[i*4+1],data[i*4+2]];
    mask[i] = gray ? Math.max(Math.abs(r-183),Math.abs(g-183),Math.abs(b-183))>22
      : Math.max(r,g,b) > (file.startsWith('noenal') ? 96 : file.includes('fairy') ? 14 : 22);
  }
  const pieces=[];
  for(let i=0;i<mask.length;i++){
    if(!mask[i]) continue;
    let x=w,y=h,X=0,Y=0,n=1;
    queue[0]=i; mask[i]=0;
    for(let j=0;j<n;j++){
      const p=queue[j], u=p%w,v=Math.floor(p/w);
      x=Math.min(x,u); y=Math.min(y,v); X=Math.max(X,u); Y=Math.max(Y,v);
      for(const k of [p-1,p+1,p-w,p+w]) if(mask[k]) {queue[n++]=k; mask[k]=0}
    }
    if(n<10000) continue;
    pieces.push({x,y,X,Y,indices:queue.slice(0,n)});
  }
  return {pieces,w,h,data};
}

// Groups are in scan order, plus the point where both wings meet.
const sheets = [
  ["normal fairy 1",1,[1,447,355],[2,1080,704],[0,1660,350],[3,2285,707]],
  ["normal fairy 2",5,[0,1032,525],[1,1707,508],[3,2387,510]],
  ["perfect fairy 1",1,[1,351,460],[3,1044,456],[0,1710,458],[2,2391,457]],
  ["normal fly 1",1,[0,506,400],[[1,2],2234,435],[[3,4],1376,690],[[5,6],506,830],
    [[7,8],2255,1190],[[9,10],1378,1260],[[11,12],504,1288]],
  ["noenal fly 2",8,[0,1376,340],[1,2269,320],[[2,3],516,380],[4,2264,730],
    [5,1371,926],[6,520,1160],[[7,8],2259,1290]],
  ["perfect fly 1",1,[[0,1],562,422],[[2,3],2064,433],[[4,7],684,818],
    [[5,6],2067,1024],[[8,9],686,1229],[[10,11],1370,1390]],
];
const size=384;
const blank=width=>sharp({create:{width,height:size,channels:4,background:"#00000000"}});
for(const [file,start,...groups] of sheets){
  const body=file.includes("fairy"), tier=file.startsWith("perfect")?"perfect":"normal";
  const {pieces,w,data}=await parts(file,body && tier==="perfect");
  for(const [i,[ids,cx,cy]] of groups.entries()){
    const group=[ids].flat().map(id=>pieces[id]);
    const x=Math.min(...group.map(p=>p.x)), y=Math.min(...group.map(p=>p.y));
    const width=Math.max(...group.map(p=>p.X))-x+1, height=Math.max(...group.map(p=>p.Y))-y+1;
    const pixels=Buffer.alloc(width*height*4);
    for(const piece of group) for(const p of piece.indices){
      const offset=((Math.floor(p/w)-y)*width+p%w-x)*4;
      pixels.writeUInt32LE(data.readUInt32LE(p*4),offset);
    }
    const raw={width,height,channels:4};
    const scale=body?312/height:Math.min(324/width,140/(cy-y),218/(height-cy+y));
    const frames=[];
    // Half stroke. Both layers share the same shoulder anchor.
    for(const factor of body?[1]:[1,.94,.79,.57,.35,.23]){
      const fw=Math.round(width*scale*factor), fh=Math.round(height*scale);
      const input=await sharp(pixels,{raw}).resize(fw,fh,{fit:"fill"}).png().toBuffer();
      frames.push({input,left:frames.length*size+192-Math.round((cx-x)*fw/width),
        top:body?66:152-Math.round((cy-y)*fh/height)});
    }
    const key=tier+"-"+(i+start);
    await blank(size*frames.length).composite(frames).webp({quality:90})
      .toFile(out+"/"+(body?"body":"wings")+"-"+key+".webp");
  }
}
