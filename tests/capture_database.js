async page => {
  await page.goto('http://localhost/phpmyadmin/index.php?route=/database/structure&db=phplab03_foundit');
  await page.waitForLoadState('networkidle');
  await page.screenshot({path:'C:/Users/ASUS/OneDrive/Desktop/PHP/PHPLab03/docs/evidence/foundit-database.png',fullPage:true});
  return page.title();
}
