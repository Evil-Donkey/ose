"use client";

import { useEffect, useRef } from "react";
import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import Image from "next/image";
import Link from "next/link";
import Container from "../../Container";
import formatSectionLabel from '@/lib/formatSectionLabel';
import { proxyImageUrl } from '@/lib/proxyImage';

gsap.registerPlugin(ScrollTrigger);

const ExitLogo = ({ logo, className }) => (
    <Image
        src={proxyImageUrl(logo.mediaItemUrl)}
        alt={logo.altText || ''}
        width={logo.mediaDetails?.width || 300}
        height={logo.mediaDetails?.height || 150}
        className={className}
        unoptimized
    />
);

const remainingGridClasses = {
    1: 'grid grid-cols-1 gap-6',
    2: 'grid grid-cols-1 md:grid-cols-2 gap-6',
    3: 'grid grid-cols-1 md:grid-cols-3 gap-6',
    4: 'grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6',
};

const Exits = ({ data }) => {
    const titleRef = useRef([]);
    const copyRef = useRef(null);
    const portfolioRef = useRef([]);

    const { title, copy, exits, sectionLabel } = data;
    const exitItems = exits || [];
    const featuredExit = exitItems[0];
    const remainingExits = exitItems.slice(1);
    const remainingCount = Math.min(remainingExits.length, 4);
    const remainingGridClass = remainingGridClasses[remainingCount] || '';

    // GSAP animations
    useEffect(() => {
        const tl = gsap.timeline();
        tl.to(titleRef.current, {
            x: 0,
            opacity: 1,
            duration: 2,
            ease: 'power4.out',
            stagger: 0.1,
            scrollTrigger: {
                trigger: titleRef.current,
                start: 'top 90%',
                scrub: 1.5,
                invalidateOnRefresh: true
            },
        })
        .to(copyRef.current, {
            opacity: 1,
            y: 0,
            duration: 1,
            ease: 'power4.out',
            scrollTrigger: {
                trigger: copyRef.current,
                start: 'top 90%',
                scrub: 1.5,
                invalidateOnRefresh: true
            },
        })
        .to(portfolioRef.current, {
            opacity: 1,
            y: 0,
            duration: .5,
            ease: 'power4.out',
            stagger: 0.01,
            scrollTrigger: {
                trigger: portfolioRef.current,
                start: 'top 90%',
                scrub: 1.5,
                invalidateOnRefresh: true
            },
        });

        return () => {
            ScrollTrigger.getAll().forEach(trigger => trigger.kill());
        };
    }, []);

    return (
        <div id={sectionLabel ? formatSectionLabel(sectionLabel) : undefined} className="bg-linear-to-t from-black/10 to-black/0">
            <Container className="py-20">
                <div className="flex flex-col items-center text-center">
                    {title && <h2 ref={titleRef} className="uppercase tracking-widest text:lg md:text-xl 2xl:mb-8 text-center font-medium opacity-0 translate-x-full">{title}</h2>}
                    {copy && <div ref={copyRef} className="w-full md:w-3/5 text-center text-blue-02 opacity-0 translate-y-20">
                        <div className="text-base md:text-xl" dangerouslySetInnerHTML={{ __html: copy }} />
                    </div>}
                </div>

                <div className="flex flex-col gap-6 mt-10 2xl:mt-16">
                    {featuredExit && (
                        <div
                            ref={el => { portfolioRef.current[0] = el }}
                            className="relative opacity-0 translate-y-20"
                        >
                            <div className="h-full w-full flex flex-col md:flex-row md:gap-8 justify-between overflow-hidden rounded-xl bg-cover bg-center bg-[url('/mobile-gradient.jpg')] lg:bg-[url('/desktop-gradient.jpg')]">
                                <div className="p-4 md:p-8 w-full md:w-3/5 xl:w-1/2 client:w-3/5 flex flex-col md:flex-row justify-between text-white">
                                    <div className="flex flex-col justify-between h-full gap-8">
                                        {featuredExit.logo && <ExitLogo logo={featuredExit.logo} className="object-cover transition-transform lg:min-w-[95%] xl:min-w-[80%] client:min-w-[80%]" />}
                                        {featuredExit.title &&
                                            <h3 className="text-3xl xl:text-4xl 2xl:text-5xl text-balance">
                                                {featuredExit.title}
                                            </h3>
                                        }
                                    </div>
                                </div>
                                <div className="p-4 md:p-8 md:pr-4 xl:pr-4 client:pr-8 w-full md:w-2/5 xl:w-1/2 client:w-2/5 flex flex-col gap-3 text-white">
                                    {featuredExit.description && <div className="text-base md:text-lg" dangerouslySetInnerHTML={{ __html: featuredExit.description }} />}
                                    {featuredExit.url && <Link href={featuredExit.url} target="_blank" className="text-lightblue hover:text-white uppercase text-sm mt-2 font-bold transition-colors duration-300">Read more</Link>}
                                </div>
                            </div>
                        </div>
                    )}

                    {remainingCount > 0 && (
                        <div className={remainingGridClass}>
                            {remainingExits.slice(0, 4).map((item, index) => {
                                const { title: exitTitle, url, logo } = item;
                                const refIndex = index + 1;
                                const isTwoUp = remainingCount === 2;

                                return (
                                    <div
                                        key={refIndex.toString()}
                                        ref={el => { portfolioRef.current[refIndex] = el }}
                                        className="relative opacity-0 translate-y-20"
                                    >
                                        <div className={`h-full w-full overflow-hidden rounded-xl bg-cover bg-center bg-[url('/mobile-gradient.jpg')] lg:bg-[url('/desktop-gradient.jpg')] ${isTwoUp ? 'flex flex-col lg:flex-row lg:gap-8 lg:items-center lg:justify-between' : 'flex flex-col gap-8'}`}>
                                            {isTwoUp ? (
                                                <>
                                                    <div className="p-4 md:p-8 lg:pe-0 w-full lg:w-3/5 xl:w-1/2 flex items-center text-white">
                                                        {logo && <ExitLogo logo={logo} className="object-contain transition-transform w-full max-w-[220px] lg:max-w-none lg:w-full xl:w-[85%] client:w-[85%]" />}
                                                    </div>
                                                    <div className="p-4 pt-0 md:p-8 md:pt-0 lg:pt-8 lg:pr-4 xl:pr-4 client:pr-8 w-full lg:w-3/5 xl:flex-1 client:w-1/2 flex flex-col justify-center gap-4 text-white">
                                                        {exitTitle &&
                                                            <h3 className="text-3xl lg:text-2xl 2xl:text-3xl text-balance">
                                                                {exitTitle}
                                                            </h3>
                                                        }
                                                        {url && <Link href={url} target="_blank" className="text-lightblue hover:text-white uppercase text-sm font-bold transition-colors duration-300">Read more</Link>}
                                                    </div>
                                                </>
                                            ) : (
                                                <div className="flex flex-col justify-between h-full gap-4 text-white p-4 md:p-8">
                                                    {logo && <ExitLogo logo={logo} className="object-cover transition-transform" />}
                                                    {exitTitle &&
                                                        <h3 className="text-3xl xl:text-[1.5rem] 2xl:text-4xl text-balance">
                                                            {exitTitle}
                                                        </h3>
                                                    }
                                                    {url && <Link href={url} target="_blank" className="text-lightblue hover:text-white uppercase text-sm font-bold transition-colors duration-300">Read more</Link>}
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>
            </Container>
        </div>
    )
};

export default Exits;
