(() => {
  'use strict';
  const start = document.getElementById('lib-zip');
  if (!start) return;
  const stop = document.getElementById('lib-stop');
  const status = document.getElementById('lib-status');
  const files = JSON.parse(document.getElementById('lib-files').textContent);
  const encoder = new TextEncoder();
  // PNGs are already compressed. Build a stored ZIP locally, with no server archives.
  const table = Uint32Array.from({length:256}, (_, n) => {
    for (let i=0;i<8;i++) n = (n >>> 1) ^ (n & 1 ? 0xedb88320 : 0);
    return n;
  });
  function archive() {
    const parts=[], index=[];
    let offset=0, length=0;
    function add(filename, bytes) {
      if (offset+bytes.length > 256*1024*1024 || index.length >= 32000)
        throw Error('Use a smaller collection for this download.');
      const name=encoder.encode(filename);
      let crc=0xffffffff;
      for(const b of bytes) crc=table[(crc^b)&255]^(crc>>>8);
      const header=new Uint8Array(30+name.length);
      const h=new DataView(header.buffer);
      h.setUint32(0,0x04034b50,true);
      h.setUint16(4,20,true);
      h.setUint16(12,33,true);
      h.setUint32(14,~crc,true);
      h.setUint32(18,bytes.length,true);
      h.setUint32(22,bytes.length,true);
      h.setUint16(26,name.length,true);
      header.set(name,30);
      const entry=new Uint8Array(46+name.length);
      const e=new DataView(entry.buffer);
      e.setUint32(0,0x02014b50,true);
      e.setUint16(4,20,true);
      entry.set(header.subarray(4,30),6);
      e.setUint32(42,offset,true);
      entry.set(name,46);
      index.push(entry);
      length+=entry.length;
      parts.push(header,bytes);
      offset+=header.length+bytes.length;
    }
    function finish(){
      const end=new DataView(new ArrayBuffer(22));
      end.setUint32(0,0x06054b50,true);
      end.setUint16(8,index.length,true);
      end.setUint16(10,index.length,true);
      end.setUint32(12,length,true);
      end.setUint32(16,offset,true);
      return new Blob([...parts,...index,end.buffer],{type:'application/zip'});
    }
    return {add,finish};
  }
  start.onclick=async()=>{
    const controller=new AbortController();
    stop.onclick=()=>controller.abort();
    stop.hidden=false;
    start.disabled=true;
    try {
      const zip=archive();
      for (const [i,file] of files.entries()) {
        status.textContent='Preparing '+(i+1)+' of '+files.length;
        const response=await fetch(file.url,{signal:controller.signal,cache:'no-store',redirect:'error'});
        if(!response.ok || response.headers.get('Content-Type')!=='image/png') throw Error('Refresh the library and try again.');
        const bytes=new Uint8Array(await response.arrayBuffer());
        if(bytes[0]!==137 || bytes[1]!==80 || bytes[2]!==78 || bytes[3]!==71) throw Error('Invalid image. Refresh and retry.');
        zip.add(file.name+'.png',bytes);
        zip.add(file.name+'.txt',encoder.encode(file.caption));
      }
      const link=document.createElement('a');
      link.href=URL.createObjectURL(zip.finish());
      link.download='talent-freelancer-banners.zip';
      link.click();
      setTimeout(()=>URL.revokeObjectURL(link.href),60000);
      status.textContent=files.length+' banners ready';
    } catch(error) {
      status.textContent=controller.signal.aborted?'Stopped':error.message;
    } finally {
      start.disabled=false;
      stop.hidden=true;
    }
  };
})();
