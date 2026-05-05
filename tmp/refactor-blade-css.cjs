const fs = require('fs');
const path = require('path');

const repoRoot = process.cwd();
const viewsRoot = path.join(repoRoot, 'resources', 'views');
const cssRoot = path.join(repoRoot, 'public', 'css', 'blade');
const globalInlineCssPath = path.join(cssRoot, 'generated', 'inline.css');

const standaloneHeadFiles = new Set([
    'welcome.blade.php',
    'admin/login.blade.php',
]);

const skippedDynamicStyles = [];
const globalInlineCssChunks = [];

function collectBladeFiles(dir) {
    const files = [];
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
        const fullPath = path.join(dir, entry.name);
        if (entry.isDirectory()) {
            files.push(...collectBladeFiles(fullPath));
            continue;
        }

        if (entry.isFile() && entry.name.endsWith('.blade.php')) {
            files.push(fullPath);
        }
    }

    return files;
}

function toPosix(relativePath) {
    return relativePath.split(path.sep).join('/');
}

function ensureSemicolon(styleValue) {
    const trimmed = styleValue.trim().replace(/\s+/g, ' ');
    return /;\s*$/.test(trimmed) ? trimmed : `${trimmed};`;
}

function fileSlug(relativePath) {
    return relativePath
        .replace(/\.blade\.php$/, '')
        .replace(/[^a-zA-Z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .toLowerCase();
}

function assetHref(relativeCssPath) {
    return `{{ asset('css/blade/${relativeCssPath}') }}`;
}

function processStyleAttributes(content, relativePath) {
    const scriptBlocks = [];
    let workingContent = content.replace(/<script\b[\s\S]*?<\/script>/gi, (match) => {
        const token = `__SCRIPT_BLOCK_${scriptBlocks.length}__`;
        scriptBlocks.push(match);
        return token;
    });

    const perFileRules = [];
    let styleCounter = 0;
    const slug = fileSlug(relativePath);

    workingContent = workingContent.replace(/<[^>]+>/g, (tag) => {
        const styleMatch = tag.match(/\sstyle\s*=\s*(['"])([\s\S]*?)\1/);

        if (!styleMatch) {
            return tag;
        }

        const rawStyle = styleMatch[2].trim();
        if (!rawStyle || /{{|{!!|}}|@|\$\{/.test(rawStyle)) {
            skippedDynamicStyles.push(`${relativePath}: ${rawStyle}`);
            return tag;
        }

        styleCounter += 1;
        const className = `${slug}__inline-${styleCounter}`;
        perFileRules.push(`.${className} { ${ensureSemicolon(rawStyle)} }`);

        let updatedTag = tag.replace(styleMatch[0], '');
        const classMatch = updatedTag.match(/\sclass\s*=\s*(['"])([\s\S]*?)\1/);

        if (classMatch) {
            const mergedClasses = `${classMatch[2]} ${className}`.trim().replace(/\s+/g, ' ');
            updatedTag = updatedTag.replace(classMatch[0], ` class=${classMatch[1]}${mergedClasses}${classMatch[1]}`);
        } else {
            updatedTag = updatedTag.replace(/\s*(\/?)>$/, ` class="${className}"$1>`);
        }

        return updatedTag;
    });

    workingContent = workingContent.replace(/__SCRIPT_BLOCK_(\d+)__/g, (_, index) => scriptBlocks[Number(index)]);

    if (perFileRules.length) {
        globalInlineCssChunks.push(`/* ${relativePath} */\n${perFileRules.join('\n')}`);
    }

    return workingContent;
}

function extractStyleBlocks(content) {
    const cssParts = [];
    const yieldedSections = [];
    let injectedLink = false;

    const updatedContent = content.replace(/<style>([\s\S]*?)<\/style>/gi, (_, cssContent) => {
        let blockContent = cssContent.trim();
        const yieldMatches = blockContent.match(/@yield\('(?:styles|page_styles)'\)/g) || [];

        if (yieldMatches.length) {
            yieldedSections.push(...yieldMatches);
            blockContent = blockContent.replace(/\s*@yield\('(?:styles|page_styles)'\)\s*/g, '\n');
        }

        if (blockContent.trim()) {
            cssParts.push(blockContent.trim());
        }

        if (!injectedLink) {
            injectedLink = true;
            return '__EXTRACTED_STYLE_LINK__';
        }

        return '';
    });

    return {
        content: updatedContent,
        css: cssParts.join('\n\n'),
        yieldedSections,
    };
}

function addGlobalInlineLink(content) {
    const globalLink = `<link rel="stylesheet" href="{{ asset('css/blade/generated/inline.css') }}">`;

    if (content.includes(globalLink) || !content.includes('</head>')) {
        return content;
    }

    return content.replace('</head>', `    ${globalLink}\n</head>`);
}

function writeCssFile(relativePath, cssContent) {
    const relativeCssPath = relativePath.replace(/\.blade\.php$/, '.css');
    const outputPath = path.join(cssRoot, ...relativeCssPath.split('/'));
    fs.mkdirSync(path.dirname(outputPath), { recursive: true });
    fs.writeFileSync(outputPath, `${cssContent.trim()}\n`, 'utf8');
    return relativeCssPath;
}

const bladeFiles = collectBladeFiles(viewsRoot).filter((filePath) => {
    const relativePath = toPosix(path.relative(viewsRoot, filePath));
    return !relativePath.startsWith('emails/');
});

for (const filePath of bladeFiles) {
    const relativePath = toPosix(path.relative(viewsRoot, filePath));
    let content = fs.readFileSync(filePath, 'utf8');
    const originalContent = content;

    const { content: contentWithoutStyles, css, yieldedSections } = extractStyleBlocks(content);
    content = contentWithoutStyles;

    let cssRelativePath = null;
    if (css.trim()) {
        cssRelativePath = writeCssFile(relativePath, css);
        const styleLink = `<link rel="stylesheet" href="${assetHref(cssRelativePath)}">`;
        const yieldSuffix = yieldedSections.length ? `\n    ${yieldedSections.join('\n    ')}` : '';
        content = content.replace('__EXTRACTED_STYLE_LINK__', `${styleLink}${yieldSuffix}`);
    } else {
        content = content.replace('__EXTRACTED_STYLE_LINK__', yieldedSections.join('\n'));
    }

    content = processStyleAttributes(content, relativePath);

    if (relativePath.startsWith('layouts/') || standaloneHeadFiles.has(relativePath)) {
        content = addGlobalInlineLink(content);
    }

    if (content !== originalContent) {
        fs.writeFileSync(filePath, content, 'utf8');
    }
}

fs.mkdirSync(path.dirname(globalInlineCssPath), { recursive: true });
fs.writeFileSync(globalInlineCssPath, `${globalInlineCssChunks.join('\n\n').trim()}\n`, 'utf8');

if (skippedDynamicStyles.length) {
    console.log('Skipped dynamic style attributes:');
    skippedDynamicStyles.forEach((entry) => console.log(`- ${entry}`));
} else {
    console.log('No dynamic style attributes were skipped.');
}
