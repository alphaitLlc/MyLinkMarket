/** @type {import('next').NextConfig} */
const nextConfig = {
  allowedDevOrigins: ['http://10.244.244.50'], // Moved out of experimental
  eslint: {
    ignoreDuringBuilds: true,
  },
  typescript: {
    ignoreBuildErrors: true,
  },
  images: {
    unoptimized: true,
  },
};

export default nextConfig;
