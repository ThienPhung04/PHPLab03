async page => {
  await page.goto('http://localhost/PHPLab03/FoundIt/');
  await page.setViewportSize({width:390,height:844});
  await page.screenshot({path:'C:/Users/ASUS/OneDrive/Desktop/PHP/PHPLab03/docs/evidence/foundit-mobile.png',fullPage:false});
  await page.setViewportSize({width:1280,height:900});
  return 'Mobile viewport captured';
}
