const fs = require('fs');
const path = require('path');

const rootDir = 'resources/js';
const cssFile = 'resources/css/app.css';

function getAllFiles(dirPath, arrayOfFiles) {
  const files = fs.readdirSync(dirPath);

  arrayOfFiles = arrayOfFiles || [];

  files.forEach(function(file) {
    if (fs.statSync(dirPath + "/" + file).isDirectory()) {
      arrayOfFiles = getAllFiles(dirPath + "/" + file, arrayOfFiles);
    } else {
      if (file.endsWith('.vue')) {
        arrayOfFiles.push(path.join(dirPath, "/", file));
      }
    }
  });

  return arrayOfFiles;
}

const vueFiles = getAllFiles(rootDir);
let extractedCSS = '';

vueFiles.forEach(file => {
  let content = fs.readFileSync(file, 'utf8');
  const styleRegex = /<style(?:\s+scoped)?>([\s\S]*?)<\/style>/gi;
  let match;
  let hasStyle = false;

  // Find all matches first to extract content
  while ((match = styleRegex.exec(content)) !== null) {
    hasStyle = true;
    const styleContent = match[1].trim();
    if (styleContent) {
        extractedCSS += `\n/* Extracted from ${file} */\n`;
        extractedCSS += styleContent + '\n';
    }
  }

  if (hasStyle) {
    // Remove the style blocks
    const newContent = content.replace(styleRegex, '');
    fs.writeFileSync(file, newContent, 'utf8');
    console.log(`Processed ${file}`);
  }
});

// Append to app.css
if (extractedCSS) {
  fs.appendFileSync(cssFile, extractedCSS, 'utf8');
  console.log(`Appended extracted CSS to ${cssFile}`);
} else {
  console.log('No CSS extracted.');
}
