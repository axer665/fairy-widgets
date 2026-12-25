// Shared by the public pricing cards and the plan request form.
export const tariffs = {
  free: {
    name:"Free", price:"0", days:7, sites:"1 сайт",
    perSite:"1 фея Normal, 3 виджета и 3 события", total:"",
    details:"Только текст. Статистика за 7 дней."
  },
  magic: {
    name:"Magic", price:"490", days:90, sites:"3 сайта",
    perSite:"5 фей, 20 виджетов и 30 событий", total:"15 фей, 60 виджетов и 90 событий",
    details:"Текст, опросы и видео. Аналитика за 90 дней."
  },
  business: {
    name:"Business", price:"1 490", days:365, sites:"10 сайтов",
    perSite:"20 фей, 100 виджетов и 150 событий", total:"200 фей, 1 000 виджетов и 1 500 событий",
    details:"Всё из Magic, аналитика за 365 дней и сравнение периодов."
  }
};
