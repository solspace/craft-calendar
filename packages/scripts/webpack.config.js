const { globSync } = require('glob');
const path = require('path');

const isProd = process.env.NODE_ENV === 'production';

module.exports = {
  mode: isProd ? 'production' : 'development',
  target: ['web', 'es5'],

  entry: () =>
    Object.fromEntries(
      globSync('src/**/*.js', { cwd: __dirname, nodir: true, posix: true })
        .sort()
        .map((file) => [`./${file}`, `./${file}`])
    ),
  output: {
    filename: (pathData) => {
      const { name } = pathData.chunk;
      return name.replace('./src/', '');
    },
    path: path.resolve(__dirname, '../plugin/src/Resources/js/scripts'),
  },

  module: {
    rules: [
      {
        test: /\.js$/,
        exclude: /node_modules/,
        use: [
          {
            loader: 'babel-loader',
          },
        ],
      },
      {
        test: /\.css$/,
        use: ['style-loader', { loader: 'css-loader' }],
      },
    ],
  },

  devtool: isProd ? false : 'eval-source-map',
  resolve: {
    extensions: ['.js'],
    alias: {
      '@cal/scripts': path.resolve(__dirname, 'src/'),
    },
  },
};
