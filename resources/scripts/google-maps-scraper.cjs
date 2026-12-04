// Usage: node google-maps-scraper.cjs <google-maps-url>
// Prints a single JSON object on stdout; diagnostics go to stderr.
const puppeteer = require('puppeteer');

const url = process.argv[2];
if (!url) {
  console.error('Missing URL argument');
  process.exit(2);
}

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

(async () => {
  const browser = await puppeteer.launch({
    headless: true,
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage'],
  });
  
  try {
    const page = await browser.newPage();
    
    // Set user agent to appear more like a regular browser
    await page.setUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36');
    
    // Set viewport to realistic size
    await page.setViewport({ width: 1366, height: 768 });
    
    console.error("Opening URL...");
    await page.goto(url, { waitUntil: 'networkidle2', timeout: 60000 });
    console.error("Page loaded");
    
    // Add random delay to simulate human behavior
    await sleep(3000 + Math.floor(Math.random() * 2000));
    
    
    console.error("Waiting for content...");
    // Wait for main content to load
    await page.waitForSelector('h1, .fontHeadlineSmall', { timeout: 15000 });
    console.error("Content loaded");
    
    // Extract business data with more flexible selectors
    const businessData = await page.evaluate(() => {
      const getTextContent = (selector) => {
        const element = document.querySelector(selector);
        return element ? element.textContent.trim() : null;
      };
      
      // More robust name selection
      const name = getTextContent('h1') || 
                  getTextContent('.fontHeadlineLarge') || 
                  getTextContent('[role="main"] .fontHeadlineSmall') ||
                  "Unknown Business";
      
      // Address can be in different places
      const addressSelectors = [
        'button[data-item-id="address"]',
        '[data-tooltip="Copy address"]',
        '.rogA2c',
        'button[aria-label*="address"]'
      ];
      
      let address = null;
      for (const selector of addressSelectors) {
        const elements = document.querySelectorAll(selector);
        if (elements.length > 0) {
          for (const el of elements) {
            const text = el.textContent.trim();
            if (text && text.length > 5) {
              address = text;
              break;
            }
          }
        }
        if (address) break;
      }
      
      // Phone with more robust selection
      const phoneSelectors = [
        'button[data-item-id^="phone:"]',
        '[data-tooltip="Copy phone number"]',
        'button[aria-label*="phone"]',
        '.rogA2c'
      ];
      
      let phone = null;
      for (const selector of phoneSelectors) {
        const elements = document.querySelectorAll(selector);
        if (elements.length > 0) {
          for (const el of elements) {
            const text = el.textContent.trim();
            if (text && /^[+\d\s\-()]{5,}$/.test(text)) {
              phone = text;
              break;
            }
          }
        }
        if (phone) break;
      }
      
      // Website with more robust selection
      const websiteSelectors = [
        'a[data-item-id="authority"]',
        'a[aria-label*="website"]',
        'a[data-tooltip="Open website"]'
      ];
      
      let website = null;
      for (const selector of websiteSelectors) {
        const element = document.querySelector(selector);
        if (element && element.href) {
          website = element.href;
          break;
        }
      }
      
      // Rating with more flexible selection
      const ratingSelectors = [
        'div[role="img"][aria-label*="stars"]',
        'span[aria-label*="stars"]',
        '.fontBodyMedium span.fontDisplayLarge'
      ];
      
      let rating = null;
      for (const selector of ratingSelectors) {
        const element = document.querySelector(selector);
        if (element) {
          const ariaLabel = element.getAttribute('aria-label');
          const text = ariaLabel || element.textContent;
          if (text) {
            const match = text.match(/(\d+(\.\d+)?)/);
            if (match) {
              rating = match[0];
              break;
            }
          }
        }
      }
      
      // Reviews count
      const reviewsSelectors = [
        'button[jsaction*="pane.rating.moreReviews"]',
        '.fontBodyMedium a[href*="reviews"]',
        'span.fontBodyMedium a[href*="reviews"]'
      ];
      
      let reviews = null;
      for (const selector of reviewsSelectors) {
        const element = document.querySelector(selector);
        if (element) {
          reviews = element.textContent.trim();
          break;
        }
      }
      
      // Additional data
      const additionalData = {};
      
      // Business hours - try multiple selectors
      const hoursSelectors = [
        'div[aria-label^="Hours"] tr',
        'div[aria-label^="Opening hours"] tr',
        'table.eK4R0e tr',
        'table.WgFkxc tr'
      ];
      
      let hoursFound = false;
      for (const selector of hoursSelectors) {
        const hourRows = document.querySelectorAll(selector);
        if (hourRows.length > 0) {
          additionalData.hours = Array.from(hourRows)
            .map(row => row.textContent.trim())
            .filter(text => text);
          hoursFound = true;
          break;
        }
      }
      
      // Categories
      const categorySelectors = [
        'button[jsaction*="pane.rating.category"]',
        'button[jsaction*="categoryContainer"]',
        'span.fontBodyMedium a[jsaction*="category"]'
      ];
      
      let categoriesFound = false;
      for (const selector of categorySelectors) {
        const elements = document.querySelectorAll(selector);
        if (elements.length > 0) {
          additionalData.categories = Array.from(elements)
            .map(el => el.textContent.trim())
            .filter(text => text);
          categoriesFound = true;
          break;
        }
      }
      
      return {
        name,
        address,
        phone,
        website,
        rating,
        reviews,
        additionalData
      };
    });
    
    console.log(JSON.stringify(businessData));
  } catch (error) {
    console.error("Scraping error:", error.message);
    process.exit(1);
  } finally {
    await browser.close();
  }
})();
